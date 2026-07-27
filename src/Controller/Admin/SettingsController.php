<?php declare(strict_types=1);
namespace SiteAddon\Controller\Admin;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\JsonModel;
use Laminas\View\Model\ViewModel;
use Laminas\Form\Form;
use Omeka\Form\ConfirmForm;
use Omeka\Stdlib\Message;
use SiteAddon\TraitGeneral;

class SettingsController extends AbstractActionController
{

    use TraitGeneral;

    public function __construct($serviceLocator = Null, $requestedName = Null, $options = Null)
    {
        $this->setServiceLocator($serviceLocator);
    }

    public function updoctrineAction()
    {

        if ($this->isAppDevMode() && $this->userIsAllowed('SiteAddon\Controller\Admin\Settings', 'updoctrine')){
            $params = [
                'process' => 'UpdateDoctrine',
            ];
            $this->jobDispatcher()->dispatch(\SiteAddon\Job\UpdateDoctrine::class, $params);
            $message = new Message(
                'Update Doctrine Module add to Jobs.' // @translate
            );
            $this->messenger()->addSuccess($message);
        }else{
            $message = new Message(
                'Update Doctrine Module not allowed.' // @translate
            );
            $this->messenger()->addError($message);
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'settings', 'action' => 'edit']);

    }

    public function uplocaletplAction()
    {

        if ($this->isAppDevMode() && $this->userIsAllowed('SiteAddon\Controller\Admin\Settings', 'uplocaletpl')){
            $params = [
                'process' => 'UpdateLocaleTemplate',
            ];
            $this->jobDispatcher()->dispatch(\SiteAddon\Job\UpdateLocaleTemplate::class, $params);
            $message = new Message(
                'Update Locale template add to Jobs.' // @translate
            );
            $this->messenger()->addSuccess($message);
        }else{
            $message = new Message(
                'Update Locale template not allowed.' // @translate
            );
            $this->messenger()->addError($message);
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'settings', 'action' => 'edit']);

    }

    public function cleanCacheAction()
    {

        if ($this->userIsAllowed('SiteAddon\Controller\Admin\Settings', 'cleaner-cache')){
            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->storage_init($this->getSets('siteaddon_cache_driver'), $this->getSets('siteaddon_cache_namespace'), $this->getSets('siteaddon_cache_life_time'));
            $cache->storage_init($this->getSets('siteaddon_cache_queries_driver'), $this->getSets('siteaddon_cache_queries_namespace'), $this->getSets('siteaddon_cache_life_time'), 'queries');
            $spaces = $cache->getCacheSpaces();
            if(!empty($spaces)){
                foreach($spaces as $name){
                    $cache->clear($name);
                }
                $message = new Message(
                    'Cache cleared success.' // @translate
                );
                $this->messenger()->addSuccess($message);
            }else{
                $message = new Message(
                    'Cache space not inited.' // @translate
                );
                $this->messenger()->addNotice($message);
            }
        }else{
            $message = new Message(
                'Clearing cache not allowed.' // @translate
            );
            $this->messenger()->addError($message);
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'settings', 'action' => 'edit']);

    }

    public function testCacheAction()
    {

        $result['default'] = $this->testingCache('siteaddon_cache_driver', 'siteaddon_cache_namespace', 'default');
        $result['queries'] = $this->testingCache('siteaddon_cache_queries_driver', 'siteaddon_cache_queries_namespace', 'queries');
        $view = new ViewModel;
        $view->setVariable('result', $result);
        return $view;

    }

    private function testingCache($cfgdrive = 'siteaddon_cache_driver', $cfgnamespace = 'siteaddon_cache_namespace', $cachespace = 'default')
    {

        $result['status'] = 'Cache no init!';

        $key = 'cache_test_key_1';
        $val = 'Cache test value';

        $tags = ['test_tag_cache'];
        $succes = [];
        try{
            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->storage_init($this->getSets($cfgdrive), $this->getSets($cfgnamespace), $this->getSets('siteaddon_cache_life_time'), $cachespace);
            $result['status'] = 'Cache init.';
            $result['cache_driver'] = $this->getSets('siteaddon_cache_driver');
            $result['cache_namespace'] = $this->getSets('siteaddon_cache_namespace');
            $result['cache_life_time'] = $this->getSets('siteaddon_cache_life_time');
            $succes[] = True;

            try{
                $cache->set($key, $val, 60, [], $cachespace);
                $result['status_set'] = 'Set cache succes.';
                $succes[] = True;
            }catch(\Exception $e){
                $result['status_set'] = 'Set cache fail!';
                $result['message_set'] = (string) $e;
                $succes[] = False;
            }

            try{
                $cached_val = $cache->get($key, $cachespace);
                $result['status_get'] = 'Get cache succes.';
                if($cached_val === $val){
                    $result['cached_val'] = 'Cache value valid.';
                    $succes[] = True;
                }else{
                    $result['cached_val'] = 'Cache value unvalid!';
                    $succes[] = False;
                }
            }catch(\Exception $e){
                $result['status_get'] = 'Get cache fail!';
                $result['message_get'] = (string) $e;
                $succes[] = False;
            }

            try{
                $cache->delete($key, $cachespace);
                $result['status_delete'] = 'Delete test cache key succes.';
                $succes[] = True;
            }catch(\Exception $e){
                $result['status_delete'] = 'Delete test cache key fail!';
                $result['message_delete'] = (string) $e;
                $succes[] = False;
            }

            try{
                $cache->set($key, $val, 60, $tags, $cachespace);
                $result['status_set_tag'] = 'Set cache with tag succes.';
                $succes[] = True;
            }catch(\Exception $e){
                $result['status_set_tag'] = 'Set cache with tag fail!';
                $result['message_set_tag'] = (string) $e;
                $succes[] = False;
            }

            try{
                $cached_val = $cache->get($key, $cachespace);
                $result['status_get_tag'] = 'Get cache with tag succes.';
                if($cached_val === $val){
                    $result['cached_val_tag'] = 'Cache value with tag valid.';
                    $succes[] = True;
                }else{
                    $result['cached_val_tag'] = 'Cache value with tag unvalid!';
                    $succes[] = False;
                }
            }catch(\Exception $e){
                $result['status_get_tag'] = 'Get cache fail!';
                $result['messageget_tag'] = (string) $e;
                $succes[] = False;
            }

            try{
                $cache->invalidateTags($tags, $cachespace);
                $result['status_invalide'] = 'Set invalid test cache key with tag succes.';
                $succes[] = True;
            }catch(\Exception $e){
                $result['status_invalide'] = 'Set invalid test cache key with tag fail!';
                $result['message_invalide_tag'] = (string) $e;
                $succes[] = False;
            }

            try{
                if($cache->get($key, $cachespace)){
                    $succes[] = False;
                    $result['status_get_check'] = 'Test cache with tag exists.';
                    $cache->delete($key, $cachespace);
                    $result['status_get_check'] = 'Test cache with tag delete.';
                }else{
                    $succes[] = True;
                    $result['status_get_check'] = 'Test cache with tag not exists.';
                }
            }catch(\Exception $e){
                $result['status_get'] = 'Get cache fail!';
                $result['message'] = (string) $e;
                $succes[] = False;
            }

        }catch(\Exception $e){
            $result['status'] = 'Cache init fail!';
            $result['message'] = (string) $e;
            $succes[] = False;
        }

        if(in_array(False, $succes)){
            $result['status_all_tests'] = 'Fail';
        }else{
            $result['status_all_tests'] = 'Succes';
        }
        return $result;

    }

    public function editAction()
    {

        $form = $this->getForm(Form::class);

        $form->add([
            'name' => 'siteaddon_in_global_settings',
            'type' => 'checkbox',
            'options' => [
                'label' => 'Reconfigure in Global Settings', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_in_global_settings',
                'value' => $this->getSets('siteaddon_in_global_settings')
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_in_site_settings',
            'type' => 'checkbox',
            'options' => [
                'label' => 'Reconfigure in Site Settings', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_in_site_settings',
                'value' => $this->getSets('siteaddon_in_site_settings')
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_enable',
            'type' => 'checkbox',
            'options' => [
                'label' => 'Browse Enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_browse_enable',
                'value' => $this->getSets('siteaddon_browse_enable')
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path',
            'type' => 'text',
            'options' => [
                'element_group' => 'search',
                'label' => 'Browse template path', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_browse_template_path'),
                'id' => 'siteaddon_browse_template_path',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path_mobile',
            'type' => 'text',
            'options' => [
                'element_group' => 'search',
                'label' => 'Browse template path (Mobile)', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_browse_template_path_mobile'),
                'id' => 'siteaddon_browse_template_path_mobile',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path_bot',
            'type' => 'text',
            'options' => [
                'element_group' => 'search',
                'label' => 'Browse template path (Bot)', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_browse_template_path_bot'),
                'id' => 'siteaddon_browse_template_path_bot',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_enable',
            'type' => 'checkbox',
            'options' => [
                'label' => 'Cache Enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_cache_enable',
                'value' => $this->getSets('siteaddon_cache_enable')
            ],
        ]);

        $form->add([
            'name' => "siteaddon_cache_driver",
            'type' => 'select',
            'options' => [
                'label' => 'Cache driver', // @translate
                'value_options' => $this->getConf('cache_drive'),
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_driver'),
                'id' => 'siteaddon_cache_driver',
                'required' => true,
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_namespace',
            'type' => 'text',
            'options' => [
                'label' => 'Cache namespace', // @translate
                'info' => 'Enter dir name or protcol:url:port, example: redis://127.0.0.1:6379.', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_namespace'),
                'id' => 'siteaddon_cache_namespace',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_ttl',
            'type' => 'text',
            'options' => [
                'label' => 'Cache TTL', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_ttl'),
                'id' => 'siteaddon_cache_ttl',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_life_time',
            'type' => 'text',
            'options' => [
                'label' => 'Cache general life time', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_life_time'),
                'id' => 'siteaddon_cache_life_time',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_excluded',
            'type' => 'textarea',
            'options' => [
                'label' => 'Cache expluded', // @translate
                'info' => 'Enter exlude one per line', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_excluded'),
                'id' => 'siteaddon_cache_excluded',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_timeout_cleaner',
            'type' => 'text',
            'options' => [
                'element_group' => 'search',
                'label' => 'Cache timeout cleaner', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_timeout_cleaner'),
                'id' => 'siteaddon_cache_timeout_cleaner',
            ],
        ]);

        $form->add([
            'name' => "siteaddon_cache_queries_driver",
            'type' => 'select',
            'options' => [
                'label' => 'Cache queries driver', // @translate
                'value_options' => $this->getConf('cache_drive'),
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_queries_driver'),
                'id' => 'siteaddon_cache_queries_driver',
                'required' => true,
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_queries_namespace',
            'type' => 'text',
            'options' => [
                'label' => 'Cache queries namespace', // @translate
                'info' => 'Enter dir name or protcol:url:port, example: redis://127.0.0.1:6379.', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_queries_namespace'),
                'id' => 'siteaddon_cache_queries_namespace',
            ],
        ]);


        $form->add([
            'name' => 'siteaddon_cache_queries_ttl',
            'type' => 'text',
            'options' => [
                'label' => 'Cache queries TTL', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_queries_ttl'),
                'id' => 'siteaddon_cache_queries_ttl',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_schema_enable',
            'type' => 'checkbox',
            'options' => [
                'label' => 'Schema Enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_schema_enable',
                'value' => $this->getSets('siteaddon_schema_enable')
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_skiplink_pageby',
            'type' => 'text',
            'options' => [
                'label' => 'String for create pagination by chars', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_skiplink_pageby'),
                'id' => 'siteaddon_skiplink_pageby',
            ],
        ]);

        $request = $this->getRequest();
        if ($request->isPost()) {
            $post = $request->getPost()->toArray();
            foreach($this->getConf('settings') as $key => $defval){
                if(isset($post[$key])){
                    $this->setSets($key, $post[$key]);
                }
            }
            $message = new Message(
                'Settings save successfully.' // @translate
            );
            $message->setEscapeHtml(false);
            $this->messenger()->addSuccess($message);
            return $this->redirect()->refresh();
        }

        $view = new ViewModel;
        $view->setVariable('form', $form);
        return $view;

    }

    public function backupsAction()
    {

        $path = $this->getConf('backups');
        $list = glob($path.'*.sql');
        $view = new ViewModel;
        $view->setVariable('list', $list);
        return $view;

    }

    public function backupingAction()
    {

        $settings = $this->getConf('settings');
        $tables = ['site_addon_browse', 'site_addon_schema', 'site_addon_myroutes'];
        $path = $this->getConf('backups');
        $r = $this->backuping_data($settings, $tables, $path);
        $view = new ViewModel;
        $view->setVariable('result', $r);
        return $view;

    }
    
    public function restoreAction()
    {

        $name = $this->params('name');

        $path = $this->getConf('backups');
        
        if(file_exists($path.$name)){
            $sql = "SET FOREIGN_KEY_CHECKS=0;";
            $sql .= file_get_contents($path.$name);
            $sql .= "SET FOREIGN_KEY_CHECKS=1;";
            try{
                $result = $this->getConnection()->executeStatement($sql);
                $this->messenger()->addSuccess('Restore successfully.'); // @translate
            }catch(\Exception $e){
                $this->getLogger()->err((string) $e);
                $this->messenger()->addError('Restore failed!'); // @translate
            }
        }else{
            $this->messenger()->addError('Restore failed - file no found!'); // @translate
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'settings', 'action' => 'backups']);
    }

    public function restoreConfirmAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $form = $this->getForm(ConfirmForm::class);
        $form->setAttribute('action', $this->url()->fromRoute('admin/site-addon/name', ['controller' => 'settings', 'action' => 'restore', 'name' => $name]));
        $view = new ViewModel();
        $view->setVariable('form', $form);
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        $view->setTemplate('roles-manager/admin/settings/restore-confirm');
        return $view->setTerminal(true);

    }

    public function deleteAction()
    {

        if ($this->getRequest()->isPost()) {
            $form = $this->getForm(ConfirmForm::class);
            $form->setData($this->getRequest()->getPost());
            if ($form->isValid()) {
                $name = $this->params('name');
                $path = $this->getConf('backups');
                if (unlink($path.$name)) {
                    $this->messenger()->addSuccess('File backup successfully deleted.'); // @translate
                }
            } else {
                $this->messenger()->addFormErrors($form);
            }
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'settings', 'action' => 'backups']);

    }

    public function deleteConfirmAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $form = $this->getForm(ConfirmForm::class);
        $form->setAttribute('action', $this->url()->fromRoute('admin/site-addon/name', ['controller' => 'settings', 'action' => 'delete', 'name' => $name]));
        $view = new ViewModel();
        $view->setVariable('form', $form);
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        $view->setTemplate('site-addon/admin/settings/delete-confirm');
        return $view->setTerminal(true);

    }

    public function detailsAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $view = new ViewModel();
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        // $view->setTemplate('roles-manager/admin/settings/delete-confirm');
        return $view->setTerminal(true);

    }

    private function infoAboutBackup($file)
    {

        $content = file_get_contents($file);
        if(stripos($content, 'Begin backup DB') !== False){
            $rc = explode("--\n--  Begin backup DB\n\n\n", $content);
            $r = strtr($rc[0], ["\n" => '<br>', '--' => '']);
        }else{
            $r = 'Information about backup no foud!';
        }
        return $r;

    }

    private function backuping_data($settings, $tables, $path) 
    {

        $time_zone = $this->getSets('time_zone');
        date_default_timezone_set($time_zone);
        $r['timestamp'] = $timestamp = date('Y-m-d H:i:s');
        $dest = $path.date('Y-m-d-H-i-s').'.sql';

        $reader = new \Laminas\Config\Reader\Ini;
        $db = $reader->fromFile(OMEKA_PATH . '/config/database.ini');

        $link = mysqli_connect($db['host'],$db['user'],$db['password'], $db['dbname']);
        mysqli_query($link, "SET NAMES 'utf8'");

        $result = '';
        $result .= "--\n-- Backup Settings\n--\n\n";

        $oi = 1;
        foreach($settings as $name => $defval){
            $value = $this->getSets($name);
            if(!empty($value)){
                if(is_array($value)){
                    $value = json_encode($value);
                    $value = addslashes($value);
                }elseif(is_string($value)){
                    $value = strtr($value, ["\r"=> '\r', "\n"=> '\n']);
                    $value = addslashes($value);
                    $value = '"'.$value.'"';
                }
                $result .= "DELETE FROM `setting` WHERE `id` = '$name';\n";
                $result .= "INSERT INTO setting VALUES('$name', '$value');\n";
                $totalCount['Settings'] = $oi;
                $oi++;
            }
        }
        $result.="\n\n\n";
        
        foreach($tables as $table)
        {

            $rc = mysqli_query($link, "SELECT * FROM `$table`;");
            $num_fields = mysqli_num_fields($rc);
            $num_rows = mysqli_num_rows($rc);

            $result.= "--\n-- Backup table $table\n--\n\n";
            $result.= 'DROP TABLE IF EXISTS '.$table.';';

            $createTable = mysqli_fetch_row(mysqli_query($link, "SHOW CREATE TABLE `$table`;"));
            $result.= "\n\n".$createTable[1].";\n\n";
            $counter = 1;

            //Over tables
            for ($i = 0; $i < $num_fields; $i++){
            //Over rows
                while($row = mysqli_fetch_row($rc)){   
                    if($counter == 1){
                        $result.= 'INSERT INTO '.$table.' VALUES(';
                    } else{
                        $result.= '(';
                    }

                    //Over fields
                    for($j=0; $j<$num_fields; $j++) 
                    {
                        if(is_string($row[$j])){
                            $row[$j] = addslashes($row[$j]);
                            $row[$j] = str_replace("\n","\\n",$row[$j]);
                        }
                        if(isset($row[$j])) {
                            $result.= '"'.$row[$j].'"' ;
                        }else{
                            $result.= '""';
                        }
                        if($j<($num_fields-1)){
                            $result.= ',';
                        }
                    }

                    if($num_rows == $counter){
                        $result.= ");\n";
                    } else{
                        $result.= "),\n";
                    }
                    $counter++;
                }
                $totalCount[$table] = $counter-1;
            }
            $result.="\n\n\n";
        }

        $head = "--    Info about Backup\n--\n--   Timestampe = $timestamp\n\n--   Total count\n";
        foreach($totalCount as $k => $v){
            $r[$k] = $v;
            $head .= "--   $k = $v\n";
        }
        $head .= "--\n--  Begin backup DB\n\n\n";

        $result = $head.$result;
        if(!file_exists($path)){
            mkdir($path, 0755, True);
        }
        if(!file_exists(dirname($path).'/.htaccess')){
            file_put_contents(dirname($path).'/.htaccess', "
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order Allow,Deny
    Deny from all
</IfModule>
");
        }
        file_put_contents($dest, $result);
        return $r;

    }

}
