<?php declare(strict_types=1);

namespace CrawlersOptimizer\Form;

use Laminas\Form\Fieldset;
use Omeka\Form\Element\PropertySelect;
use CrawlersOptimizer\TraitGeneral;

class SiteSettingsFieldset extends Fieldset
{

    use TraitGeneral;

    public function addFields($form): void
    {

        $form->add([
            'name' => 'crawlersoptimizer_enable',
            'type' => 'checkbox',
            'options' => [
                'element_group' => 'search',
                'label' => 'Crawlers Optimizer enable', // @translate
                'checked_value' => 'true',
                'unchecked_value' => 'false',
            ],
            'attributes' => [
                'id' => 'crawlersoptimizer_enable',
                'value' => $this->getSiteSets('crawlersoptimizer_enable'),
            ],
        ]);

        $form->add([
            'name' => 'crawlersoptimizer_template_path',
            'type' => 'text',
            'options' => [
                'element_group' => 'search',
                'label' => 'Crawlers Optimizer template path', // @translate
                'info' => '', // @translate
            ],
            'attributes' => [
                'value' => $this->getSiteSets('crawlersoptimizer_template_path'),
                'id' => 'crawlersoptimizer_template_path',
            ],
        ]);

        $this->FilterAllowEmpty[] = 'adminaddon_search_fasets';

    }

}
