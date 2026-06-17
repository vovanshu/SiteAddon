<?php declare(strict_types=1);

namespace SiteAddon\Form;

use Laminas\Form\Fieldset;
use Omeka\Form\Element\PropertySelect;
use SiteAddon\TraitGeneral;

class SiteSettingsFieldset extends Fieldset
{

    use TraitGeneral;

    public function addFields($form): void
    {

        $form->add([
            'name' => 'siteaddon_browse_enable',
            'type' => 'checkbox',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'disabled' => ($this->getSets('siteaddon_browse_enable') == 'true' ? true : false),
                'id' => 'siteaddon_enable',
                'value' => $this->getItSets('siteaddon_browse_enable'),
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path',
            'type' => 'text',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse template path', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSiteSets('siteaddon_browse_template_path'),
                'id' => 'siteaddon_browse_template_path',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path_mobile',
            'type' => 'text',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse template path (Mobile)', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSiteSets('siteaddon_browse_template_path_mobile'),
                'id' => 'siteaddon_browse_template_path_mobile',
            ],
        ]);

        $form->add([
            'name' => 'siteaddon_browse_template_path_bot',
            'type' => 'text',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse template path (Bot)', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSiteSets('siteaddon_browse_template_path_bot'),
                'id' => 'siteaddon_browse_template_path_bot',
            ],
        ]);

        $this->FilterAllowEmpty[] = 'siteaddon_browse_enable';
    }

}
