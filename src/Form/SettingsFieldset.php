<?php declare(strict_types=1);

namespace SiteAddon\Form;

use Laminas\Form\Fieldset;
use Omeka\Form\Element\PropertySelect;
use SiteAddon\TraitGeneral;

class SettingsFieldset extends Fieldset
{

    use TraitGeneral;

    public function addFields($form): void
    {

        $form->add([
            'name' => 'siteaddon_cache_enable',
            'type' => 'checkbox',
            'options' => [
                'element_group' => 'display',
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
            'name' => 'siteaddon_cache_ttl',
            'type' => 'text',
            'options' => [
                'element_group' => 'display',
                'label' => 'Cache TTL', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_ttl'),
                'id' => 'siteaddon_cache_ttl',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_cache_timeout_cleaner',
            'type' => 'text',
            'options' => [
                'element_group' => 'display',
                'label' => 'Cache timeout cleaner', // @translate
                'info' => 'If set 0 then disabled, set in seconds', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_cache_timeout_cleaner'),
                'id' => 'siteaddon_cache_timeout_cleaner',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_enable',
            'type' => 'checkbox',
            'options' => [
                'element_group' => 'display',
                'label' => 'Browse enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'siteaddon_enable',
                'value' => $this->getSets('siteaddon_browse_enable'),
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path',
            'type' => 'text',
            'options' => [
                'element_group' => 'display',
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
                'element_group' => 'display',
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
                'element_group' => 'display',
                'label' => 'Browse template path (Bot)', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('siteaddon_browse_template_path_bot'),
                'id' => 'siteaddon_browse_template_path_bot',
            ],
        ]);

        $this->FilterAllowEmpty[] = 'siteaddon_browse_enable';
    }

}
