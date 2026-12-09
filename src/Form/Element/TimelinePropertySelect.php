<?php
namespace MappingExtensions\Form\Element;

use NumericDataTypes\Entity\NumericDataTypesInterval;
use NumericDataTypes\Entity\NumericDataTypesTimestamp;
use NumericDataTypes\Form\Element\NumericPropertySelect;

class TimelinePropertySelect extends NumericPropertySelect
{
    private ?array $timelineOptions = null;

    public function getValueOptions(): array
    {
        if ($this->timelineOptions !== null) {
            return $this->timelineOptions;
        }

        $options = array_column(parent::getValueOptions(), null, 'value');
        foreach ([
            'numeric:timestamp' => NumericDataTypesTimestamp::class,
            'numeric:interval' => NumericDataTypesInterval::class,
        ] as $type => $entity) {
            // Imports and API writes can supply numeric dates beyond the resource template.
            $properties = $this->getEntityManager()->createQueryBuilder()
                ->select('DISTINCT p.id, p.label')
                ->from($entity, 'numericValue')
                ->join('numericValue.property', 'p')
                ->getQuery()
                ->getArrayResult();
            foreach ($properties as $property) {
                $value = sprintf('%s:%s', $type, $property['id']);
                $options[$value] ??= [
                    'value' => $value,
                    'label' => sprintf('%s (%s)', $property['label'], $type),
                ];
            }
        }

        usort($options, static fn ($first, $second) => strcasecmp($first['label'], $second['label']));
        return $this->timelineOptions = $options;
    }
}
