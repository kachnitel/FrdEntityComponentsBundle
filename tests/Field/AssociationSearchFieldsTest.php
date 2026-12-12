<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Tests\Field;

use Kachnitel\EntityComponentsBundle\Components\Field\CollectionField;
use Kachnitel\EntityComponentsBundle\Components\Field\DefaultEditabilityResolver;
use Kachnitel\EntityComponentsBundle\Components\Field\RelationshipField;
use Kachnitel\EntityComponentsBundle\DependencyInjection\Compiler\AttachmentManagerPass;
use Kachnitel\EntityComponentsBundle\DependencyInjection\Compiler\JoinTableNormalizerPass;
use Kachnitel\EntityComponentsBundle\Doctrine\JoinTableNormalizerSubscriber;
use Kachnitel\EntityComponentsBundle\KachnitelEntityComponentsBundle;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestCatalogItemEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestCatalogOwnerEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestTagEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestOwnerEntity;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesMethod;

/**
 * Association live search over configurable columns.
 *
 * The target entity (FieldTestCatalogItemEntity) has only `sku` and `description` —
 * no name/label/title — so without `searchFields` only numeric IDs can be searched.
 */
#[CoversNothing]
#[UsesClass(DefaultEditabilityResolver::class)]
#[UsesMethod(KachnitelEntityComponentsBundle::class, 'build')]
#[UsesMethod(KachnitelEntityComponentsBundle::class, 'getPath')]
#[UsesMethod(KachnitelEntityComponentsBundle::class, 'loadExtension')]
#[UsesMethod(KachnitelEntityComponentsBundle::class, 'prependExtension')]
#[UsesMethod(AttachmentManagerPass::class, 'process')]
#[UsesMethod(JoinTableNormalizerPass::class, 'process')]
#[UsesMethod(JoinTableNormalizerPass::class, 'collectResolvedEntities')]
#[UsesMethod(JoinTableNormalizerSubscriber::class, '__construct')]
#[UsesMethod(JoinTableNormalizerSubscriber::class, 'loadClassMetadata')]
#[UsesMethod(JoinTableNormalizerSubscriber::class, 'replace')]
#[UsesMethod(JoinTableNormalizerSubscriber::class, 'shortName')]
#[UsesMethod(JoinTableNormalizerSubscriber::class, 'toSnakeCase')]
#[Group('field')]
#[Group('field-association-search')]
class AssociationSearchFieldsTest extends FieldTestCase
{
    /**
     * @return array{owner: FieldTestCatalogOwnerEntity, a: FieldTestCatalogItemEntity, b: FieldTestCatalogItemEntity, c: FieldTestCatalogItemEntity}
     */
    private function createFixtures(): array
    {
        $a = new FieldTestCatalogItemEntity('WID-100', 'Blue widget');
        $b = new FieldTestCatalogItemEntity('WID-200', 'Red widget');
        $c = new FieldTestCatalogItemEntity('GAD-300', 'Blue gadget');
        $this->em->persist($a);
        $this->em->persist($b);
        $this->em->persist($c);

        $owner = new FieldTestCatalogOwnerEntity();
        $this->em->persist($owner);
        $this->em->flush();

        return ['owner' => $owner, 'a' => $a, 'b' => $b, 'c' => $c];
    }

    private function relationship(FieldTestCatalogOwnerEntity $owner, array $searchFields = []): RelationshipField
    {
        $component               = $this->getFieldComponent(RelationshipField::class);
        $component->searchFields = $searchFields;
        $component->mount($owner, 'item');

        return $component;
    }

    private function collection(FieldTestCatalogOwnerEntity $owner, array $searchFields = []): CollectionField
    {
        $component               = $this->getFieldComponent(CollectionField::class);
        $component->searchFields = $searchFields;
        $component->mount($owner, 'items');

        return $component;
    }

    /**
     * @param array<array{id: int|string, label: string}> $results
     * @return list<string>
     */
    private function labels(array $results): array
    {
        $labels = array_column($results, 'label');
        sort($labels);

        return $labels;
    }

    // ── Without searchFields: id-only fallback (the reported problem) ─────────

    public function testTextQueryFindsNothingWithoutSearchFieldsWhenNoNameColumn(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner']);

        $component->searchQuery = 'widget';

        $this->assertSame([], $component->getSearchResults());
    }

    public function testNumericQueryStillMatchesIdWithoutSearchFields(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner']);

        $component->searchQuery = (string) $f['b']->getId();
        $results                = $component->getSearchResults();

        $this->assertCount(1, $results);
        $this->assertSame($f['b']->getId(), $results[0]['id']);
    }

    // ── With searchFields ─────────────────────────────────────────────────────

    public function testSearchFieldsMatchesSingleColumn(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku']);

        $component->searchQuery = 'GAD';

        $this->assertSame(['GAD-300 — Blue gadget'], $this->labels($component->getSearchResults()));
    }

    public function testSearchIsCaseInsensitive(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku']);

        $component->searchQuery = 'gad-3';

        $this->assertCount(1, $component->getSearchResults());
    }

    public function testSearchFieldsMatchesAnyOfSeveralColumns(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku', 'description']);

        $component->searchQuery = 'widget';

        $this->assertSame(
            ['WID-100 — Blue widget', 'WID-200 — Red widget'],
            $this->labels($component->getSearchResults()),
        );
    }

    /** Words are AND-ed, each may match a different column. */
    public function testMultiWordQueryRequiresEveryWordAcrossColumns(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku', 'description']);

        $component->searchQuery = 'wid blue';

        $this->assertSame(['WID-100 — Blue widget'], $this->labels($component->getSearchResults()));
    }

    public function testMultiWordQueryWithNoCommonRowReturnsEmpty(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku', 'description']);

        $component->searchQuery = 'gad red';

        $this->assertSame([], $component->getSearchResults());
    }

    public function testExtraWhitespaceBetweenWordsIsIgnored(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku', 'description']);

        $component->searchQuery = "  wid   blue  ";

        $this->assertCount(1, $component->getSearchResults());
    }

    public function testWhitespaceOnlyQueryReturnsEmpty(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku']);

        $component->searchQuery = '   ';

        $this->assertSame([], $component->getSearchResults());
    }

    public function testSearchFieldsCanIncludeId(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['sku', 'id']);

        $component->searchQuery = (string) $f['c']->getId();
        $ids                    = array_column($component->getSearchResults(), 'id');

        $this->assertContains($f['c']->getId(), $ids);
    }

    // ── Validation of the override ────────────────────────────────────────────

    /** Unmapped names must never reach DQL; with nothing valid left it falls back to auto-detect. */
    public function testUnmappedSearchFieldsAreIgnoredAndDoNotThrow(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['nope', 'sku; DROP TABLE x']);

        $component->searchQuery = 'widget';

        $this->assertSame([], $component->getSearchResults());
    }

    public function testValidFieldsAreKeptWhenMixedWithUnmappedOnes(): void
    {
        $f         = $this->createFixtures();
        $component = $this->relationship($f['owner'], ['nope', 'sku']);

        $component->searchQuery = 'GAD';

        $this->assertCount(1, $component->getSearchResults());
    }

    // ── CollectionField shares the behaviour ──────────────────────────────────

    public function testCollectionFieldSearchesConfiguredColumns(): void
    {
        $f         = $this->createFixtures();
        $component = $this->collection($f['owner'], ['sku', 'description']);

        $component->searchQuery = 'blue';

        $this->assertSame(
            ['GAD-300 — Blue gadget', 'WID-100 — Blue widget'],
            $this->labels($component->getSearchResults()),
        );
    }

    public function testCollectionFieldWithoutSearchFieldsFindsNothingByText(): void
    {
        $f         = $this->createFixtures();
        $component = $this->collection($f['owner']);

        $component->searchQuery = 'blue';

        $this->assertSame([], $component->getSearchResults());
    }

    // ── Auto-detect picks up the widened priority list ────────────────────────

    /**
     * FieldTestTagEntity has `name`; behaviour unchanged for the default case.
     */
    public function testAutoDetectStillSearchesNameColumn(): void
    {
        $tag = new FieldTestTagEntity('Electronics');
        $this->em->persist($tag);
        $owner = new FieldTestOwnerEntity('X');
        $this->em->persist($owner);
        $this->em->flush();

        $component = $this->getFieldComponent(RelationshipField::class);
        $component->mount($owner, 'primaryTag');
        $component->searchQuery = 'ELECTRO';

        $this->assertCount(1, $component->getSearchResults());
    }
}
