<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field\Traits;

use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Auto-detects which entity fields to search against for live association search.
 *
 * Used by AssociationFieldTrait to power the search input in RelationshipField
 * and CollectionField components.
 *
 * ## Field priority
 *
 * Search fields are chosen in this order from the target entity's mapped fields:
 *   name → label → title → displayName → value → code → id
 *
 * Every field from the list that exists in the entity's metadata is searched
 * (OR-ed together). If none exist, the search falls back to id-only
 * (numeric queries only).
 *
 * ## Explicit override
 *
 * Callers can pass their own column list (see AssociationFieldTrait::$searchFields).
 * Override entries that are not mapped fields on the target entity are dropped, since
 * the names end up in DQL. If nothing valid remains, auto-detection is used.
 *
 * ## Display field priority
 *
 * DISPLAY_FIELD_PRIORITY is used by AssociationFieldTrait::resolveLabel() to pick
 * a human-readable property when __toString() is not available.
 */
trait AssociationSearchTrait
{
    /**
     * Property names tried in order when resolving a human-readable label for a
     * related entity that has no __toString() method.
     *
     * @var list<string>
     */
    protected const DISPLAY_FIELD_PRIORITY = ['name', 'label', 'title'];

    /**
     * Property names tried when auto-detecting search fields.
     *
     * @var list<string>
     */
    private const SEARCH_FIELD_PRIORITY = ['name', 'label', 'title', 'displayName', 'value', 'code', 'id'];

    /**
     * Resolve which fields to search against for the given target entity metadata.
     *
     * The $entityName parameter is intentionally kept as an extensibility hook:
     * classes using this trait can override this method and apply per-entity
     * custom logic (e.g. different search fields for a specific entity type).
     * It is unused in this base implementation by design.
     *
     * @param ClassMetadata<object> $metadata    Target entity Doctrine metadata
     * @param string                $entityName  Short class name (available for overrides in subclasses)
     * @param list<string>|null     $override    Explicit field list; null = auto-detect from metadata
     *
     * @return list<string> Non-empty list of field names to include in search queries
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function resolveSearchFields(ClassMetadata $metadata, string $entityName, ?array $override): array
    {
        if ($override !== null && $override !== []) {
            $valid = array_values(array_filter(
                $override,
                static fn(string $field): bool => $field === 'id' || $metadata->hasField($field),
            ));

            if ($valid !== []) {
                return $valid;
            }
        }

        return $this->getAutoDetectedSearchFields($metadata);
    }

    /**
     * Detect searchable fields by checking SEARCH_FIELD_PRIORITY against mapped fields.
     *
     * @param ClassMetadata<object> $metadata
     * @return list<string>
     */
    private function getAutoDetectedSearchFields(ClassMetadata $metadata): array
    {
        $detected = [];

        foreach (self::SEARCH_FIELD_PRIORITY as $field) {
            if ($metadata->hasField($field)) {
                $detected[] = $field;
            }
        }

        // Always fall back to at least id so an all-numeric query still works
        return $detected !== [] ? $detected : ['id'];
    }
}
