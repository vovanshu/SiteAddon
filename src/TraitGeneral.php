<?php

namespace SiteAddon;

require_once __DIR__ . '/TraitCommon.php';

use Omeka\Permissions\Acl;
use DeviceDetector\ClientHints;
use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Device\AbstractDeviceParser;
use SiteAddon\TraitCommon;

trait TraitGeneral
{

    use TraitCommon;

    protected $FilterAllowEmpty = [];

    public function memFilterAllowEmpty($allowedEmpty = False)
    {

        if(!empty($allowedEmpty)){
            $this->FilterAllowEmpty = array_merge_recursive($this->FilterAllowEmpty, $allowedEmpty);
        }
        return $this->FilterAllowEmpty;

    }

    public function getBrowseTemplatePath()
    {

        $UA = $this->getUserAgent();
        if($UA->isBot()){
            $name = 'siteaddon_browse_template_path_bot';
        }elseif($UA->isMobile()){
            $name = 'siteaddon_browse_template_path_mobile';
        }else{
            $name = 'siteaddon_browse_template_path';
        }
        $global = $this->getSets($name);
        $slug = $this->getStatus()->getRouteParam('site-slug');
        $siteID = $this->getSiteID($slug);
        return $this->getSiteSettings()->get($name, $global, $siteID);

    }

    public function getItSets($name)
    {

        $global = $this->getSets($name);
        $slug = $this->getStatus()->getRouteParam('site-slug');
        $siteID = $this->getSiteID($slug);
        if(!empty($siteID)){
            return $this->getSiteSettings()->get($name, $global, $siteID);
        }
        return $global;

    }

    public function getUserAgent()
    {

        AbstractDeviceParser::setVersionTruncation(AbstractDeviceParser::VERSION_TRUNCATION_NONE);
        if(!empty($_SERVER['HTTP_USER_AGENT'])){
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
        }else{
            $userAgent = 'unknown';
        }
        $clientHints = ClientHints::factory($_SERVER);
        $rc = new DeviceDetector($userAgent, $clientHints);
        $rc->parse();
        return $rc;

    }

    public function getCustomConfigsVal($key, $child = Null)
    {

        $file = OMEKA_PATH . '/config/custom.config.php';
        $config = [];
        if(file_exists($file)){
            if(function_exists('opcache_invalidate')){
                opcache_invalidate($file, true);    
            }
            $config = (include $file);
        }
        $rc = False;
        if(!empty($config) && !empty($config[$this->moduleName][$key])){
            $rc = $config[$this->moduleName][$key];
            if(!empty($child) && !empty($config[$this->moduleName][$key][$child])){
                $rc = $config[$this->moduleName][$key][$child]; 
            }else{
                $rc = False;
            }

        }
        return $rc;

    }


    private function setCustomConfigsVal($key, $child = Null, $val = Null)
    {

        $file = OMEKA_PATH . '/config/custom.config.php';
        $config = file_exists($file) ? include $file : [];

        if(!empty($val)){
            if(!empty($child)){
                $config[$this->moduleName][$key][$child] = $val;
            }else{
                $config[$this->moduleName][$key] = $val;
            }
        }else{
            if(!empty($child)){
                if(isset($config[$this->moduleName][$key][$child])){
                    unset($config[$this->moduleName][$key][$child]);
                }
            }
            if(isset($config[$this->moduleName][$key]) && empty($config[$this->moduleName][$key])){
                unset($config[$this->moduleName][$key]);
            }
        }

        if(isset($config[$this->moduleName]) && empty($config[$this->moduleName])){
            unset($config[$this->moduleName]);
        }

        $content = "<?php\n\nreturn " . var_export($config, true) . ";\n";
        file_put_contents($file, $content);

    }

}
