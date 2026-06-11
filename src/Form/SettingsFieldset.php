<?php declare(strict_types=1);

namespace CrawlersOptimizer\Form;

use Laminas\Form\Fieldset;
use Omeka\Form\Element\PropertySelect;
use CrawlersOptimizer\TraitGeneral;

class SettingsFieldset extends Fieldset
{

    use TraitGeneral;

    public function addFields($form): void
    {

        $form->add([
            'name' => 'crawlersoptimizer_cache_enable',
            'type' => 'checkbox',
            'options' => [
                // 'element_group' => 'general',
                'label' => 'Cache Enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'crawlersoptimizer_cache_enable',
                'value' => $this->getSets('crawlersoptimizer_cache_enable')
            ],
        ]);


        $form->add([
            'name' => 'crawlersoptimizer_browse_enable',
            'type' => 'checkbox',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'crawlersoptimizer_enable',
                'value' => $this->getSets('crawlersoptimizer_browse_enable'),
            ],
        ]);

        $form->add([
            'name' => 'crawlersoptimizer_browse_template_path',
            'type' => 'text',
            'options' => [
                'element_group' => 'browse',
                'label' => 'Browse template path', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSets('crawlersoptimizer_browse_template_path'),
                'id' => 'crawlersoptimizer_browse_template_path',
            ],
        ]);

        $this->FilterAllowEmpty[] = 'crawlersoptimizer_browse_enable';
    }

}
