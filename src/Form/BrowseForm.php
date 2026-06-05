<?php declare(strict_types=1);

namespace CrawlersOptimizer\Form;

use Laminas\Form\Element;
use Laminas\Form\Form;
// use Omeka\Form\Element;
use Interop\Container\ContainerInterface;
use Laminas\EventManager\EventManagerAwareTrait;
use Laminas\EventManager\Event;
use Omeka\Permissions\Acl;
use CrawlersOptimizer\TraitGeneral;

class BrowseForm extends Form
{

    use EventManagerAwareTrait;
    use TraitGeneral;

    public function init(): void
    {

        $this->setAttribute('id', 'browse-form');

        $this
            ->add([
                'name' => 'o:name',
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Name', // @translate
                ],
                'attributes' => [
                    'id' => 'name',
                    'required' => true,
                ],
            ]);
        $this
            ->add([
                'name' => 'o:label',
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Label', // @translate
                ],
                'attributes' => [
                    'id' => 'label',
                    'required' => true,
                ],
            ]);
        $this
            ->add([
                'name' => 'o:active',
                'type' => 'checkbox',
                'options' => [
                    'label' => 'Active', // @translate
                    'info' => 'Select this if you want contract to be active.', // @translate
                ],
                'attributes' => [
                    'id' => 'active',
                ],
            ]);

        $this
            ->add([
                'name' => 'o:type',
                'type' => 'select',
                'options' => [
                    'label' => 'Type', // @translate
                    'value_options' => $this->getConf('browse_types'),
                ],
                'attributes' => [
                    'id' => 'type',
                    'required' => true,
                ],
            ]);

        $this
            ->add([
                'name' => "properities",
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Properities', // @translate
                ],
                'attributes' => [
                    'id' => 'properities',
                    'required' => false,
                ],
            ]);

        $this
            ->add([
                'name' => "sort_by",
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Sort by', // @translate
                ],
                'attributes' => [
                    'id' => 'sort_by',
                    'required' => false,
                ],
            ]);

        $this
            ->add([
                'name' => "sort_order",
                'type' => 'select',
                'options' => [
                    'label' => 'Sort order', // @translate
                    'value_options' => $this->getConf('browser_sort_orders'),
                ],
                'attributes' => [
                    'id' => 'sort_order',
                    'required' => true,
                ],
            ]);

        $addEvent = new Event('form.add_elements', $this);
        $this->getEventManager()->triggerEvent($addEvent);

        $inputFilter = $this->getInputFilter();

        $inputFilter->add([
            'name' => 'o:active',
            'allow_empty' => true,
        ]);

        $inputFilter->add([
            'name' => "properities",
            'allow_empty' => true,
        ]);

        $inputFilter->add([
            'name' => "sort_by",
            'allow_empty' => true,
        ]);
        
        $filterEvent = new Event('form.add_input_filters', $this, ['inputFilter' => $inputFilter]);
        $this->getEventManager()->triggerEvent($filterEvent);

    }

}
