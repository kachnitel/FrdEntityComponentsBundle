<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field\Traits;

use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Shared logic for association field components (RelationshipField, CollectionField).
 *
 * Composes AssociationSearchTrait to reuse search field auto-detection
 * (priority list: name → label → title → displayName → value → code → id).
 *
 * Requires the using class to provide:
 *   - $this->entityManager   (from AbstractEditableField)
 *   - $this->entityClass     (LiveProp on AbstractEditableField)
 *   - $this->property        (LiveProp on AbstractEditableField)
 *   - getTargetEntityClass() (from PropertyInfoTrait)
 *   - getEntity()            (from AbstractEditableField)
 *
 * ## Search behaviour
 *
 * The query is split on whitespace. Every word must match (AND), and a word matches
 * when ANY of the searched columns contains it (OR), case-insensitively. So "red shirt"
 * finds a row whose `name` is "Red" and whose `sku` is "SHIRT-1".
 *
 * Which columns are searched:
 *   - `$searchFields` when set (entries that are not mapped fields on the target entity
 *     are ignored — they end up in DQL, so they are validated against Doctrine metadata)
 *   - otherwise auto-detected, see {@see AssociationSearchTrait}
 */
trait AssociationFieldTrait
{
    use AssociationSearchTrait;

    /**
     * Live search query. Bound to the search input in the template.
     * Triggers a re-render which calls getSearchResults().
     */
    #[LiveProp(writable: true)]
    public string $searchQuery = '';

    /**
     * Mapped columns of the TARGET entity to search. Empty = auto-detect.
     *
     * Deliberately not writable: the client must not be able to choose columns.
     *
     * ```twig
     * <twig:K:Entity:Field:Relationship :entity="product" property="supplier"
     *     :searchFields="['name', 'vatNumber']" />
     * ```
     *
     * @var list<string>
     */
    #[LiveProp]
    public array $searchFields = [];

    // ── Target metadata ────────────────────────────────────────────────────────

    /**
     * @return ClassMetadata<object>
     * @throws \RuntimeException when property is not an association
     */
    private function getTargetMetadata(): ClassMetadata
    {
        $targetClass = $this->getTargetEntityClass();

        if ($targetClass === null) {
            throw new \RuntimeException(sprintf(
                '"%s::$%s" is not a Doctrine association.',
                $this->entityClass,
                $this->property,
            ));
        }

        return $this->entityManager->getClassMetadata($targetClass);
    }

    // ── Search ─────────────────────────────────────────────────────────────────

    /**
     * Run a live search against the target entity.
     * Returns an empty array when the query is blank (no DB call).
     *
     * Results are capped at 20 and include {id, label} pairs for template rendering.
     *
     * @return array<array{id: int|string, label: string}>
     */
    public function getSearchResults(): array
    {
        $tokens = preg_split('/\s+/', trim($this->searchQuery), -1, PREG_SPLIT_NO_EMPTY);

        if ($tokens === false || $tokens === []) {
            return [];
        }

        $targetClass    = $this->getTargetEntityClass();
        $targetMetadata = $this->getTargetMetadata();
        $targetName     = (new \ReflectionClass($targetClass))->getShortName();

        $searchFields = $this->resolveSearchFields(
            $targetMetadata,
            $targetName,
            $this->searchFields !== [] ? $this->searchFields : null,
        );

        $qb = $this->entityManager->getRepository($targetClass)->createQueryBuilder('e');

        foreach ($tokens as $t => $token) {
            $orX = $this->buildTokenCondition($qb, $searchFields, $token, $t);

            if ($orX->count() === 0) {
                // This word cannot match any searched column (e.g. text against an id-only search).
                return [];
            }

            $qb->andWhere($orX);
        }

        /** @var object[] $results */
        $results = $qb->setMaxResults(20)->getQuery()->getResult();

        return array_map(fn(object $item): array => [
            'id'    => method_exists($item, 'getId') ? $item->getId() : 0,
            'label' => $this->resolveLabel($item),
        ], $results);
    }

    /**
     * OR of "column contains token" over all searched columns for a single word.
     *
     * @param list<string> $searchFields
     */
    private function buildTokenCondition(
        \Doctrine\ORM\QueryBuilder $qb,
        array $searchFields,
        string $token,
        int $tokenIndex,
    ): \Doctrine\ORM\Query\Expr\Orx {
        $orX = $qb->expr()->orX();

        foreach ($searchFields as $i => $field) {
            $param = "s_{$tokenIndex}_{$i}";

            if ($field === 'id') {
                if (ctype_digit($token)) {
                    $orX->add($qb->expr()->eq('e.id', ':' . $param));
                    $qb->setParameter($param, (int) $token);
                }

                continue;
            }

            $orX->add($qb->expr()->like('LOWER(e.' . $field . ')', ':' . $param));
            $qb->setParameter($param, '%' . mb_strtolower($token) . '%');
        }

        return $orX;
    }

    // ── Label resolution ───────────────────────────────────────────────────────

    /**
     * Resolve a human-readable label for a related entity.
     *
     * Resolution order:
     *   1. __toString() when available
     *   2. First DISPLAY_FIELD_PRIORITY field that exists on the entity
     *   3. ClassName #ID fallback
     *
     * Add __toString() or a named display field (name/label/title) to the related entity
     * for the best label.
     */
    protected function resolveLabel(object $entity): string
    {
        if (method_exists($entity, '__toString')) {
            return (string) $entity;
        }

        foreach (self::DISPLAY_FIELD_PRIORITY as $field) {
            if (property_exists($entity, $field)) {
                return (string) ($entity->$field ?? '');
            }
            $getter = 'get' . ucfirst($field);
            if (method_exists($entity, $getter)) {
                return (string) $entity->$getter();
            }
        }

        $shortName = (new \ReflectionClass($entity))->getShortName();
        if (method_exists($entity, 'getId')) {
            return $shortName . ' #' . $entity->getId();
        }

        return $shortName;
    }
}
