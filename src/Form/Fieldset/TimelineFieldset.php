<?php
namespace MappingExtensions\Form\Fieldset;

use Laminas\Form\Fieldset;
use MappingExtensions\Form\Element\TimelinePropertySelect;
use NumericDataTypes\Form\Element\NumericPropertySelect;
use Omeka\Form\Element\PropertySelect;
use Omeka\Stdlib\HtmlPurifier;

class TimelineFieldset extends Fieldset
{
    protected $htmlPurifier;

    public function init()
    {
        $this->add([
            'type' => 'text',
            'name' => 'o:block[__blockIndex__][o:data][timeline][title_headline]',
            'options' => [
                'label' => 'Title headline', // @translate
            ],
        ]);
        $this->add([
            'type' => 'textarea',
            'name' => 'o:block[__blockIndex__][o:data][timeline][title_text]',
            'options' => [
                'label' => 'Title text', // @translate
            ],
            'attributes' => [
                'class' => 'block-html full wysiwyg',
            ],
        ]);
        $this->add([
            'type' => 'select',
            'name' => 'o:block[__blockIndex__][o:data][timeline][fly_to]',
            'options' => [
                'label' => 'Fly to', // @translate
                'info' => 'Select the maximum zoom when focusing the selected timeline item. Filter changes keep the current map view.', // @translate
                'empty_option' => 'Event marker, zoom 13 (default)', // @translate
                'value_options' => [
                    '0' => 'Event marker, zoom 0', // @translate
                    '2' => 'Event marker, zoom 2', // @translate
                    '4' => 'Event marker, zoom 4', // @translate
                    '6' => 'Event marker, zoom 6', // @translate
                    '8' => 'Event marker, zoom 8', // @translate
                    '10' => 'Event marker, zoom 10', // @translate
                    '12' => 'Event marker, zoom 12', // @translate
                    '13' => 'Event marker, zoom 13', // @translate
                    '14' => 'Event marker, zoom 14', // @translate
                    '16' => 'Event marker, zoom 16', // @translate
                    '18' => 'Event marker, zoom 18', // @translate
                ],
            ],
        ]);
        $this->add([
            'type' => 'checkbox',
            'name' => 'o:block[__blockIndex__][o:data][timeline][show_contemporaneous]',
            'options' => [
                'label' => 'Show contemporaneous events?', // @translate
                'info' => 'Check this if you want to show all events on the map that overlap the current event. This also applies when a Fly to zoom is selected.', // @translate
            ],
        ]);
        $this->add([
            'type' => 'select',
            'name' => 'o:block[__blockIndex__][o:data][timeline][timenav_position]',
            'options' => [
                'label' => 'Timeline navigation position', // @translate
                'info' => 'Select the position of the timeline navigation.', // @translate
                'value_options' => [
                    'full_width_below' => 'Below timeline slides', // @translate
                    'full_width_above' => 'Above timeline slides', // @translate
                ],
            ],
        ]);
        $this->add([
            'type' => 'select',
            'name' => 'o:block[__blockIndex__][o:data][timeline][layout]',
            'options' => [
                'label' => 'Timeline layout', // @translate
                'value_options' => [
                    'below' => 'Full width below map', // @translate
                    'beside' => 'Beside map', // @translate
                ],
            ],
        ]);
        $this->add([
            'type' => 'text',
            'name' => 'o:block[__blockIndex__][o:data][timeline][font_family]',
            'options' => [
                'label' => 'Timeline font family', // @translate
                'info' => 'Leave blank to keep the default timeline font. Otherwise enter a font stack, for example Georgia, serif. Fonts must already be available on the site.', // @translate
            ],
        ]);
        foreach ([
            'text_color' => 'Timeline text colour', // @translate
            'background_color' => 'Timeline background colour', // @translate
        ] as $key => $label) {
            $this->add([
                'type' => 'text',
                'name' => "o:block[__blockIndex__][o:data][timeline][$key]",
                'options' => [
                    'label' => $label,
                    'info' => 'Optional hex colour, for example #333333. Leave blank to keep the default timeline colours.', // @translate
                ],
                'attributes' => ['placeholder' => '#333333'],
            ]);
        }
        $this->add([
            'type' => 'select',
            'name' => 'o:block[__blockIndex__][o:data][timeline][row_group_by]',
            'options' => [
                'label' => 'Group timeline rows by', // @translate
                'info' => 'Keep each category in a separate labelled band. Overlapping events may use adjacent rows within that category.', // @translate
                'value_options' => [
                    '' => 'None (automatic rows)', // @translate
                    'resource_template' => 'Resource template', // @translate
                    'resource_class' => 'Resource class', // @translate
                    'property' => 'Property values', // @translate
                ],
            ],
            'attributes' => ['class' => 'mapping-timeline-row-group-by'],
        ]);
        $this->add([
            'type' => PropertySelect::class,
            'name' => 'o:block[__blockIndex__][o:data][timeline][row_group_property]',
            'options' => [
                'label' => 'Timeline row property', // @translate
                'info' => 'Choose a property such as schema:category. Each value gets a labelled row; items with multiple values appear in each row. Items without a value appear under No value.', // @translate
                'empty_option' => '',
                'term_as_value' => true,
            ],
            'attributes' => [
                'class' => 'chosen-select mapping-timeline-row-property',
                'data-placeholder' => 'Select property…', // @translate
            ],
        ]);
        $this->add([
            'type' => 'select',
            'name' => 'o:block[__blockIndex__][o:data][timeline][marker_rows]',
            'options' => [
                'label' => 'Maximum timeline marker rows', // @translate
                'info' => 'Set the maximum number of rows available for timeline markers. More rows make the timeline navigation taller and reduce marker overlap. When rows are grouped, the timeline grows as needed to show every category.', // @translate
                'value_options' => [
                    '4' => '4', // @translate
                    '6' => '6', // @translate
                    '8' => '8', // @translate
                    '10' => '10', // @translate
                ],
            ],
        ]);
        if (class_exists(NumericPropertySelect::class)) {
            $this->add([
                'type' => TimelinePropertySelect::class,
                'name' => 'o:block[__blockIndex__][o:data][timeline][data_type_properties]',
                'options' => [
                    'label' => 'Property', // @translate
                    'info' => 'Select the timestamp or interval property for the timeline and its optional date range filter.', // @translate
                    'empty_option' => '',
                    'numeric_data_type' => ['timestamp', 'interval'],
                    'numeric_data_type_disambiguate' => true,
                ],
                'attributes' => [
                    'class' => 'chosen-select',
                    'data-placeholder' => 'Select property…', // @translate
                ],
            ]);
            $this->add([
                'type' => 'checkbox',
                'name' => 'o:block[__blockIndex__][o:data][timeline][show_date_filter]',
                'options' => [
                    'label' => 'Show date range filter', // @translate
                    'info' => 'Show a year slider using the selected timeline property.', // @translate
                ],
            ]);
        }
    }

    public function filterBlockData(array $rawData)
    {
        $timeline = is_array($rawData['timeline'] ?? null) ? $rawData['timeline'] : [];
        // Preserve enabled sliders saved with the earlier timeline mode selector.
        $showDateFilter = array_key_exists('show_date_filter', $timeline)
            ? in_array($timeline['show_date_filter'], [true, 1, '1'], true)
            : ($timeline['mode'] ?? '') === 'range';
        $data = [
            'timeline' => [
                'show_date_filter' => $showDateFilter,
                'title_headline' => null,
                'title_text' => null,
                'fly_to' => null,
                'show_contemporaneous' => null,
                'timenav_position' => 'full_width_below',
                'layout' => 'below',
                'font_family' => '',
                'text_color' => '',
                'background_color' => '',
                'marker_rows' => '4',
                'row_group_by' => '',
                'row_group_property' => '',
                'data_type_properties' => null,
            ],
        ];

        if (isset($rawData['timeline']['title_headline'])) {
            $data['timeline']['title_headline'] = $this->htmlPurifier->purify($rawData['timeline']['title_headline']);
        }
        if (isset($rawData['timeline']['title_text'])) {
            $data['timeline']['title_text'] = $this->htmlPurifier->purify($rawData['timeline']['title_text']);
        }
        if (isset($rawData['timeline']['fly_to']) && is_numeric($rawData['timeline']['fly_to'])) {
            $data['timeline']['fly_to'] = $rawData['timeline']['fly_to'];
        }
        if (isset($rawData['timeline']['show_contemporaneous']) && $rawData['timeline']['show_contemporaneous']) {
            $data['timeline']['show_contemporaneous'] = true;
        }
        if (isset($rawData['timeline']['timenav_position']) && in_array($rawData['timeline']['timenav_position'], ['full_width_below', 'full_width_above'])) {
            $data['timeline']['timenav_position'] = $rawData['timeline']['timenav_position'];
        }
        if (in_array($rawData['timeline']['layout'] ?? '', ['below', 'beside'], true)) {
            $data['timeline']['layout'] = $rawData['timeline']['layout'];
        }
        $font = $rawData['timeline']['font_family'] ?? '';
        // Only accept font names and stacks, never arbitrary CSS declarations.
        if (is_string($font) && strlen($font) <= 255 && preg_match('/^[\p{L}\p{N} ,\'"_-]*$/u', $font)) {
            $data['timeline']['font_family'] = trim($font);
        }
        foreach (['text_color', 'background_color'] as $key) {
            $color = $rawData['timeline'][$key] ?? '';
            if (is_string($color) && preg_match('/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $color)) {
                $data['timeline'][$key] = $color;
            }
        }
        if (in_array($rawData['timeline']['row_group_by'] ?? '', ['resource_template', 'resource_class'], true)) {
            $data['timeline']['row_group_by'] = $rawData['timeline']['row_group_by'];
        }
        $groupProperty = $rawData['timeline']['row_group_property'] ?? '';
        if (is_string($groupProperty)
            && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*:[a-zA-Z0-9_.-]+$/D', trim($groupProperty))
        ) {
            $data['timeline']['row_group_property'] = trim($groupProperty);
            if (($rawData['timeline']['row_group_by'] ?? '') === 'property') {
                $data['timeline']['row_group_by'] = 'property';
            }
        }
        if (isset($rawData['timeline']['marker_rows'])
            && in_array((string) $rawData['timeline']['marker_rows'], ['4', '6', '8', '10'], true)
        ) {
            $data['timeline']['marker_rows'] = (string) $rawData['timeline']['marker_rows'];
        }
        if (isset($rawData['timeline']['data_type_properties'])) {
            // Anticipate future use of multiple numeric properties per
            // timeline by saving an array of properties.
            if (is_string($rawData['timeline']['data_type_properties'])) {
                $rawData['timeline']['data_type_properties'] = [$rawData['timeline']['data_type_properties']];
            }
            if (is_array($rawData['timeline']['data_type_properties'])) {
                foreach ($rawData['timeline']['data_type_properties'] as $dataTypeProperty) {
                    if (is_string($dataTypeProperty)) {
                        $dataTypeProperty = explode(':', $dataTypeProperty);
                        if (3 === count($dataTypeProperty)) {
                            [$namespace, $type, $propertyId] = $dataTypeProperty;
                            if ('numeric' === $namespace
                                && in_array($type, ['timestamp', 'interval'])
                                && is_numeric($propertyId)
                            ) {
                                $data['timeline']['data_type_properties'][] = sprintf('%s:%s:%s', $namespace, $type, $propertyId);
                            }
                        }
                    }
                }
            }
        }

        return $data;
    }

    public function setHtmlPurifier(HtmlPurifier $htmlPurifier)
    {
        $this->htmlPurifier = $htmlPurifier;
    }
}
