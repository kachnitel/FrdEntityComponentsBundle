<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Tests\Field;

use DateTime;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Kachnitel\EntityComponentsBundle\Components\Field\DefaultEditabilityResolver;
use Kachnitel\EntityComponentsBundle\DependencyInjection\Compiler\AttachmentManagerPass;
use Kachnitel\EntityComponentsBundle\KachnitelEntityComponentsBundle;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestOwnerEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestTagEntity;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * Tests that `templates/components/field/_display.html.twig` correctly renders
 * every possible `value` type without throwing an exception.
 *
 * Covered scenarios:
 *   - null
 *   - bool true / false
 *   - int, float
 *   - string (empty and non-empty)
 *   - DateTime / DateTimeImmutable  → formatted via |date filter
 *   - BackedEnum              → enum .value string
 *   - UnitEnum                → enum .name string
 *   - iterable / array        → joined values
 *   - object with __toString()         → __toString() result
 *   - object with name getter          → getName() result
 *   - object with label getter         → getLabel() result
 *   - object with title getter         → getTitle() result
 *   - object with only id getter       → "#ID" fallback
 *   - Doctrine proxy after em->clear() → no toString crash
 *
 * Note: an object with *no* .id, *no* recognised enum properties, and *no*
 * __toString cannot be safely rendered by Twig without a custom extension.
 * Such objects are not valid field values in this bundle's domain and are
 * intentionally not covered.
 */
#[CoversNothing]
#[UsesClass(DefaultEditabilityResolver::class)]
#[UsesClass(KachnitelEntityComponentsBundle::class)]
#[UsesClass(AttachmentManagerPass::class)]
#[Group('field')]
#[Group('field-display-template')]
class DisplayTemplateTest extends FieldTestCase
{
    private function renderDisplay(mixed $value): string
    {
        /** @var \Twig\Environment $twig */
        $twig = static::getContainer()->get('twig');

        return trim($twig->render(
            '@KachnitelEntityComponents/components/field/_display.html.twig',
            ['value' => $value],
        ));
    }

    // ── null ──────────────────────────────────────────────────────────────────

    #[Test]
    public function testNullRendersEmDashInsideTextMutedSpan(): void
    {
        $html = $this->renderDisplay(null);

        $this->assertStringContainsString('—', $html);
        $this->assertStringContainsString('text-muted', $html);
    }

    // ── bool ──────────────────────────────────────────────────────────────────

    #[Test]
    public function testTrueRendersYes(): void
    {
        $this->assertStringContainsString('Yes', $this->renderDisplay(true));
    }

    #[Test]
    public function testFalseRendersNo(): void
    {
        $this->assertStringContainsString('No', $this->renderDisplay(false));
    }

    #[Test]
    public function testTrueAndFalseRenderDifferently(): void
    {
        $this->assertNotSame(
            $this->renderDisplay(true),
            $this->renderDisplay(false),
        );
    }

    // ── scalars ───────────────────────────────────────────────────────────────

    #[Test]
    public function testIntegerRendersNumericString(): void
    {
        $this->assertStringContainsString('42', $this->renderDisplay(42));
    }

    #[Test]
    public function testFloatRendersDecimalString(): void
    {
        $this->assertStringContainsString('3.14', $this->renderDisplay(3.14));
    }

    #[Test]
    public function testNonEmptyStringRendersValue(): void
    {
        $this->assertStringContainsString('Hello World', $this->renderDisplay('Hello World'));
    }

    #[Test]
    public function testEmptyStringRendersWithoutError(): void
    {
        $this->assertIsString($this->renderDisplay(''));
    }

    // ── iterable ─────────────────────────────────────────────────────────────

    #[Test]
    public function testArrayRendersJoinedValues(): void
    {
        $html = $this->renderDisplay(['foo', 'bar', 'baz']);
        $this->assertStringContainsString('foo', $html);
        $this->assertStringContainsString('bar', $html);
        $this->assertStringContainsString('baz', $html);
    }

    #[Test]
    public function testEmptyArrayRendersWithoutError(): void
    {
        $this->assertIsString($this->renderDisplay([]));
    }

    #[Test]
    public function testIterableOfEntitiesWithoutToStringDoesNotThrow(): void
    {
        $html = $this->renderDisplay([
            new DisplayTestEntityWithName('Alpha'),
            new DisplayTestEntityWithIdOnly(7),
        ]);

        $this->assertStringContainsString('Alpha', $html);
        $this->assertStringContainsString('#7', $html);
        $this->assertStringContainsString(', ', $html);
    }

    #[Test]
    public function testCollectionOfEntitiesWithoutToStringDoesNotThrow(): void
    {
        $html = $this->renderDisplay(new \Doctrine\Common\Collections\ArrayCollection([
            new DisplayTestEntityWithTitle('Order A'),
            new DisplayTestEntityWithTitle('Order B'),
        ]));

        $this->assertStringContainsString('Order A, Order B', preg_replace('/\s+/', ' ', $html));
    }

    // ── DateTime / DateTimeImmutable ──────────────────────────────────────────

    /**
     * This is the exact crash case from the bug report.
     * DateTime has no __toString() and must NOT be passed bare to {{ value }}.
     */
    #[Test]
    public function testDateTimeDoesNotThrowStringConversionError(): void
    {
        $dt = new DateTime('2025-03-15 12:00:00');

        // Must not throw "Object of class DateTime could not be converted to string"
        $this->assertIsString($this->renderDisplay($dt));
    }

    #[Test]
    public function testDateTimeRendersFormattedDate(): void
    {
        $dt   = new DateTime('2025-06-15 14:30:00');
        $html = $this->renderDisplay($dt);

        $this->assertStringContainsString('2025-06-15', $html);
        $this->assertStringNotContainsString('text-muted', $html, 'DateTime must not render as null placeholder');
    }

    #[Test]
    public function testDateTimeRendersTime(): void
    {
        $dt   = new DateTime('2025-06-15 14:30:00');
        $html = $this->renderDisplay($dt);

        $this->assertStringContainsString('14:30', $html);
    }

    #[Test]
    public function testDateTimeImmutableDoesNotThrow(): void
    {
        $this->assertIsString($this->renderDisplay(new DateTimeImmutable('2024-12-31')));
    }

    #[Test]
    public function testDateTimeImmutableRendersFormattedDate(): void
    {
        $dt   = new DateTimeImmutable('2024-01-01 09:00:00');
        $html = $this->renderDisplay($dt);

        $this->assertStringContainsString('2024-01-01', $html);
    }

    // ── enums ─────────────────────────────────────────────────────────────────

    #[Test]
    public function testBackedEnumRendersEnumValue(): void
    {
        $html = $this->renderDisplay(DisplayTestBackedStatus::Active);
        $this->assertStringContainsString('active', $html);
    }

    #[Test]
    public function testUnitEnumRendersEnumName(): void
    {
        $html = $this->renderDisplay(DisplayTestUnitStatus::Pending);
        $this->assertStringContainsString('Pending', $html);
    }

    // ── entity objects (the bug scenario) ─────────────────────────────────────

    /**
     * A related entity with __toString() — highest priority display path.
     * This is the exact crash case from the bug report.
     */
    #[Test]
    public function testEntityWithToStringUsesToString(): void
    {
        $tag = new FieldTestTagEntity('Electronics');
        $this->em->persist($tag);
        $this->em->flush();

        $this->assertStringContainsString('Electronics', $this->renderDisplay($tag));
    }

    #[Test]
    public function testEntityWithNameGetterRendersName(): void
    {
        $this->assertStringContainsString(
            'Display Name',
            $this->renderDisplay(new DisplayTestEntityWithName('Display Name')),
        );
    }

    #[Test]
    public function testEntityWithLabelGetterRendersLabel(): void
    {
        $this->assertStringContainsString(
            'My Label',
            $this->renderDisplay(new DisplayTestEntityWithLabel('My Label')),
        );
    }

    #[Test]
    public function testEntityWithTitleGetterRendersTitle(): void
    {
        $this->assertStringContainsString(
            'My Title',
            $this->renderDisplay(new DisplayTestEntityWithTitle('My Title')),
        );
    }

    #[Test]
    public function testEntityWithOnlyIdRendersHashIdFallback(): void
    {
        $html = $this->renderDisplay(new DisplayTestEntityWithIdOnly(99));

        $this->assertStringContainsString('#', $html);
        $this->assertStringContainsString('99', $html);
    }

    /**
     * A Doctrine proxy (lazy-loaded ManyToOne) must not trigger
     * "Object of class Proxies\\__CG__\\... could not be converted to string".
     */
    #[Test]
    public function testDoctrineProxyDoesNotCrashWithStringConversionError(): void
    {
        $tag = new FieldTestTagEntity('Proxy Tag');
        $this->em->persist($tag);

        $owner = new FieldTestOwnerEntity('Post');
        $owner->setPrimaryTag($tag);
        $this->em->persist($owner);
        $this->em->flush();

        $this->em->clear();
        $reloaded = $this->em->find(FieldTestOwnerEntity::class, $owner->getId());
        $this->assertNotNull($reloaded);

        $related = $reloaded->getPrimaryTag();
        $this->assertNotNull($related);

        $html = $this->renderDisplay($related);

        $this->assertStringNotContainsString('Proxies\\__CG__', $html);
        $this->assertStringContainsString('Proxy Tag', $html);
    }

    // ── iterable of objects (regression: "Object of class … could not be converted to string") ──

    /**
     * Regression: items inside an iterable used to go through |join, which string-casts
     * each item and throws for entities without __toString() (e.g. App\Entity\Order).
     */
    #[Test]
    public function testArrayOfEntitiesWithoutToStringDoesNotThrow(): void
    {
        $html = $this->renderDisplay([
            new DisplayTestEntityWithName('Alpha'),
            new DisplayTestEntityWithIdOnly(7),
        ]);

        $this->assertSame('Alpha, #7', $html);
    }

    #[Test]
    public function testCollectionOfEntitiesWithoutToStringRendersTitles(): void
    {
        $html = $this->renderDisplay(new ArrayCollection([
            new DisplayTestEntityWithTitle('Order A'),
            new DisplayTestEntityWithTitle('Order B'),
        ]));

        $this->assertSame('Order A, Order B', $html);
    }

    #[Test]
    public function testCollectionOfEntitiesWithToStringUsesToString(): void
    {
        $html = $this->renderDisplay(new ArrayCollection([
            new FieldTestTagEntity('One'),
            new FieldTestTagEntity('Two'),
        ]));

        $this->assertSame('One, Two', $html);
    }

    #[Test]
    public function testMixedIterableDispatchesPerItem(): void
    {
        $html = $this->renderDisplay([
            DisplayTestBackedStatus::Active,
            DisplayTestUnitStatus::Pending,
            new DisplayTestEntityWithLabel('Lbl'),
            new DateTime('2025-06-15 14:30:00'),
            true,
            42,
            'text',
        ]);

        $this->assertSame('active, Pending, Lbl, 2025-06-15 14:30, Yes, 42, text', $html);
    }

    #[Test]
    public function testSingleItemIterableHasNoSeparator(): void
    {
        $html = $this->renderDisplay([new DisplayTestEntityWithName('Solo')]);

        $this->assertSame('Solo', $html);
        $this->assertStringNotContainsString(',', $html);
    }

    #[Test]
    public function testNullItemInsideIterableRendersPlaceholder(): void
    {
        $html = $this->renderDisplay(['a', null, 'b']);

        $this->assertStringContainsString('a, ', $html);
        $this->assertStringContainsString('text-muted', $html);
        $this->assertStringEndsWith(', b', $html);
    }

    #[Test]
    public function testEmptyCollectionRendersNothing(): void
    {
        $this->assertSame('', $this->renderDisplay(new ArrayCollection()));
    }

    #[Test]
    public function testStringIsNotTreatedAsIterable(): void
    {
        $this->assertSame('abc', $this->renderDisplay('abc'));
    }

    /**
     * Real ORM collection (PersistentCollection of lazily loaded entities), as the
     * Collection field passes it after em->clear().
     */
    public function testPersistentCollectionFromOrmRenders(): void
    {
        $owner = new FieldTestOwnerEntity('Post');
        foreach (['Red', 'Green'] as $name) {
            $tag = new FieldTestTagEntity($name);
            $this->em->persist($tag);
            $owner->addTag($tag);
        }
        $this->em->persist($owner);
        $this->em->flush();
        $id = $owner->getId();

        $this->em->clear();
        $reloaded = $this->em->find(FieldTestOwnerEntity::class, $id);
        $this->assertNotNull($reloaded);

        $html = $this->renderDisplay($reloaded->getTags());

        $this->assertStringContainsString('Red', $html);
        $this->assertStringContainsString('Green', $html);
        $this->assertStringNotContainsString('Proxies\\__CG__', $html);
    }

    // ── escaping ──────────────────────────────────────────────────────────────

    #[Test]
    public function testStringValueIsHtmlEscaped(): void
    {
        $html = $this->renderDisplay('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function testEntityNameIsHtmlEscaped(): void
    {
        $html = $this->renderDisplay(new DisplayTestEntityWithName('<b>x</b>'));

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
    }

    #[Test]
    public function testIterableItemsAreHtmlEscaped(): void
    {
        $html = $this->renderDisplay([new DisplayTestEntityWithName('<i>a</i>'), '<u>b</u>']);

        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringNotContainsString('<u>', $html);
        $this->assertStringContainsString('&lt;i&gt;a&lt;/i&gt;', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html, 'Items must not be double-escaped');
    }

    // ── dispatch priority ────────────────────────────────────────────────────

    #[Test]
    public function testNamePreferredOverLabelAndTitle(): void
    {
        $entity = new class {
            public function getId(): int { return 1; }
            public function getName(): string { return 'N'; }
            public function getLabel(): string { return 'L'; }
            public function getTitle(): string { return 'T'; }
        };

        $this->assertSame('N', $this->renderDisplay($entity));
    }

    #[Test]
    public function testToStringPreferredOverName(): void
    {
        $entity = new class {
            public function getId(): int { return 1; }
            public function getName(): string { return 'N'; }
            public function __toString(): string { return 'S'; }
        };

        $this->assertSame('S', $this->renderDisplay($entity));
    }

    // ── no-throw data provider covering full matrix ───────────────────────────

    /**
     * Smoke-test: none of these values should throw.
     *
     * @return iterable<string, array{0: mixed}>
     */
    public static function noThrowProvider(): iterable
    {
        yield 'null'               => [null];
        yield 'true'               => [true];
        yield 'false'              => [false];
        yield 'int zero'           => [0];
        yield 'int positive'       => [42];
        yield 'int negative'       => [-7];
        yield 'float'              => [1.5];
        yield 'empty string'       => [''];
        yield 'string'             => ['hello'];
        yield 'empty array'        => [[]];
        yield 'string array'       => [['a', 'b']];
        yield 'backed enum'        => [DisplayTestBackedStatus::Active];
        yield 'unit enum'          => [DisplayTestUnitStatus::Pending];
        yield 'obj name'           => [new DisplayTestEntityWithName('x')];
        yield 'obj label'          => [new DisplayTestEntityWithLabel('x')];
        yield 'obj title'          => [new DisplayTestEntityWithTitle('x')];
        yield 'obj id only'        => [new DisplayTestEntityWithIdOnly(1)];
        yield 'datetime'           => [new DateTime('2025-01-01 10:00:00')];
        yield 'datetime_immutable' => [new DateTimeImmutable('2025-06-15 14:30:00')];
        yield 'obj array'          => [[new DisplayTestEntityWithName('x')]];
        yield 'array of objects'   => [[new DisplayTestEntityWithName('x'), new DisplayTestEntityWithIdOnly(1)]];
        yield 'array with null'    => [['a', null]];
    }

    #[DataProvider('noThrowProvider')]
    #[Test]
    public function testValueDoesNotThrow(mixed $value): void
    {
        $this->assertIsString($this->renderDisplay($value));
    }
}

// ── Local fixtures ────────────────────────────────────────────────────────────

enum DisplayTestBackedStatus: string
{
    case Active   = 'active';
    case Inactive = 'inactive';
}

enum DisplayTestUnitStatus
{
    case Pending;
    case Done;
}

class DisplayTestEntityWithName
{
    public function __construct(private readonly string $name) {}
    public function getId(): int { return 1; }
    public function getName(): string { return $this->name; }
}

class DisplayTestEntityWithLabel
{
    public function __construct(private readonly string $label) {}
    public function getId(): int { return 2; }
    public function getLabel(): string { return $this->label; }
}

class DisplayTestEntityWithTitle
{
    public function __construct(private readonly string $title) {}
    public function getId(): int { return 3; }
    public function getTitle(): string { return $this->title; }
}

class DisplayTestEntityWithIdOnly
{
    public function __construct(private readonly int $id) {}
    public function getId(): int { return $this->id; }
}
