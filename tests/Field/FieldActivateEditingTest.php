<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Tests\Field;

use Kachnitel\EntityComponentsBundle\Components\Field\AbstractEditableField;
use Kachnitel\EntityComponentsBundle\Components\Field\BoolField;
use Kachnitel\EntityComponentsBundle\Components\Field\CollectionField;
use Kachnitel\EntityComponentsBundle\Components\Field\DateField;
use Kachnitel\EntityComponentsBundle\Components\Field\DefaultEditabilityResolver;
use Kachnitel\EntityComponentsBundle\Components\Field\EnumField;
use Kachnitel\EntityComponentsBundle\Components\Field\FloatField;
use Kachnitel\EntityComponentsBundle\Components\Field\IntField;
use Kachnitel\EntityComponentsBundle\Components\Field\RelationshipField;
use Kachnitel\EntityComponentsBundle\Components\Field\StringField;
use Kachnitel\EntityComponentsBundle\DependencyInjection\Compiler\AttachmentManagerPass;
use Kachnitel\EntityComponentsBundle\KachnitelEntityComponentsBundle;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestDateEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestOwnerEntity;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestStatus;
use Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures\FieldTestTagEntity;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Validator\Validation;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Environment;
use Twig\Runtime\EscaperRuntime;

/**
 * Regression tests for "empty input on first edit".
 *
 * Real-world flow: the component is mounted with editMode=false (page load), then the
 * user clicks ✎ in a separate request. Edit state must reflect the entity at that moment,
 * for every field type, and again after cancel → re-activate.
 *
 * Also covers the AbstractEditableField::loadEditState() hook contract (when it is called,
 * in which order relative to the entity refresh) and BC for subclasses that don't
 * implement it.
 */
#[CoversNothing]
#[UsesClass(DefaultEditabilityResolver::class)]
#[UsesClass(KachnitelEntityComponentsBundle::class)]
#[UsesClass(AttachmentManagerPass::class)]
#[Group('field')]
#[Group('field-activate-editing')]
class FieldActivateEditingTest extends FieldTestCase
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Mount like a fresh page load: editMode is false.
     *
     * @template T of AbstractEditableField
     * @param class-string<T> $class
     * @return T
     */
    private function mounted(string $class, object $entity, string $property): AbstractEditableField
    {
        $component = $this->getFieldComponent($class);
        $component->mount($entity, $property);

        return $component;
    }

    private function persist(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }

    // ── Populated on activate: String / Date / Enum (lazy fields) ─────────────

    public function testStringIsNotLoadedOnMountButPopulatedOnActivate(): void
    {
        $entity = (new FieldTestEntity())->setName('Cube Right Standard');
        $this->persist($entity);

        $component = $this->mounted(StringField::class, $entity, 'name');
        $this->assertNull($component->currentValue, 'Lazy: nothing loaded in display mode');

        $component->activateEditing();

        $this->assertSame('Cube Right Standard', $component->currentValue);
    }

    public function testStringPopulatedOnActivateAfterCancel(): void
    {
        $entity = (new FieldTestEntity())->setName('Persisted');
        $this->persist($entity);

        $component = $this->mounted(StringField::class, $entity, 'name');
        $component->activateEditing();
        $component->currentValue = 'Draft';
        $component->cancelEdit();
        $component->activateEditing();

        $this->assertSame('Persisted', $component->currentValue);
    }

    public function testStringNullValueStaysNullOnActivate(): void
    {
        $entity = new FieldTestEntity();
        $this->persist($entity);

        $component = $this->mounted(StringField::class, $entity, 'name');
        $component->activateEditing();

        $this->assertNull($component->currentValue);
    }

    public function testDatePopulatedOnActivate(): void
    {
        $entity = (new FieldTestDateEntity())->setBirthDate(new \DateTime('2000-01-15'));
        $this->persist($entity);

        $component = $this->mounted(DateField::class, $entity, 'birthDate');
        $this->assertNull($component->dateValue);

        $component->activateEditing();

        $this->assertSame('2000-01-15', $component->dateValue);
    }

    public function testDatetimePopulatedOnActivate(): void
    {
        $entity = (new FieldTestDateEntity())->setCreatedAt(new \DateTime('2024-06-01 12:30:00'));
        $this->persist($entity);

        $component = $this->mounted(DateField::class, $entity, 'createdAt');
        $component->activateEditing();

        $this->assertSame('2024-06-01T12:30', $component->dateValue);
    }

    public function testDatePopulatedOnActivateAfterCancel(): void
    {
        $entity = (new FieldTestDateEntity())->setBirthDate(new \DateTime('2000-01-15'));
        $this->persist($entity);

        $component = $this->mounted(DateField::class, $entity, 'birthDate');
        $component->activateEditing();
        $component->dateValue = '1999-12-31';
        $component->cancelEdit();
        $component->activateEditing();

        $this->assertSame('2000-01-15', $component->dateValue);
    }

    public function testEnumPopulatedOnActivate(): void
    {
        $entity = (new FieldTestEntity())->setStatus(FieldTestStatus::Archived);
        $this->persist($entity);

        $component = $this->mounted(EnumField::class, $entity, 'status');
        $this->assertNull($component->selectedValue);

        $component->activateEditing();

        $this->assertSame('archived', $component->selectedValue);
    }

    public function testEnumPopulatedOnActivateAfterCancel(): void
    {
        $entity = (new FieldTestEntity())->setStatus(FieldTestStatus::Active);
        $this->persist($entity);

        $component = $this->mounted(EnumField::class, $entity, 'status');
        $component->activateEditing();
        $component->selectedValue = 'archived';
        $component->cancelEdit();

        $this->assertSame('active', $component->selectedValue, 'cancelEdit reloads the persisted value');

        $component->activateEditing();

        $this->assertSame('active', $component->selectedValue);
    }

    // ── Fresh on activate: eager fields ───────────────────────────────────────

    public function testIntReflectsEntityChangedAfterMount(): void
    {
        $entity = (new FieldTestEntity())->setCount(5);
        $this->persist($entity);

        $component = $this->mounted(IntField::class, $entity, 'count');
        $this->assertSame(5, $component->currentValue, 'Eager: loaded on mount');

        $entity->setCount(7);
        $component->activateEditing();

        $this->assertSame(7, $component->currentValue);
    }

    public function testFloatReflectsEntityChangedAfterMount(): void
    {
        $entity = (new FieldTestEntity())->setScore(1.5);
        $this->persist($entity);

        $component = $this->mounted(FloatField::class, $entity, 'score');
        $entity->setScore(2.5);
        $component->activateEditing();

        $this->assertEqualsWithDelta(2.5, $component->currentValue, 0.0001);
    }

    public function testBoolReflectsEntityChangedAfterMount(): void
    {
        $entity = (new FieldTestEntity())->setActive(false);
        $this->persist($entity);

        $component = $this->mounted(BoolField::class, $entity, 'active');
        $this->assertFalse($component->currentValue);

        $entity->setActive(true);
        $component->activateEditing();

        $this->assertTrue($component->currentValue);
    }

    public function testRelationshipReflectsEntityChangedAfterMount(): void
    {
        $tag1  = new FieldTestTagEntity('A');
        $tag2  = new FieldTestTagEntity('B');
        $owner = (new FieldTestOwnerEntity('O'))->setPrimaryTag($tag1);
        $this->persist($tag1, $tag2, $owner);

        $component = $this->mounted(RelationshipField::class, $owner, 'primaryTag');
        $this->assertSame($tag1->getId(), $component->selectedId);

        $owner->setPrimaryTag($tag2);
        $component->searchQuery = 'stale query';
        $component->activateEditing();

        $this->assertSame($tag2->getId(), $component->selectedId);
        $this->assertSame('', $component->searchQuery);
    }

    public function testCollectionReflectsEntityChangedAfterMount(): void
    {
        $tag1  = new FieldTestTagEntity('A');
        $tag2  = new FieldTestTagEntity('B');
        $owner = new FieldTestOwnerEntity('O');
        $owner->addTag($tag1);
        $this->persist($tag1, $tag2, $owner);

        $component = $this->mounted(CollectionField::class, $owner, 'tags');
        $this->assertSame([$tag1->getId()], $component->selectedIds);

        $owner->addTag($tag2);
        $component->activateEditing();

        $this->assertEqualsCanonicalizing([$tag1->getId(), $tag2->getId()], $component->selectedIds);
    }

    // ── Template rendering: the user-visible symptom ──────────────────────────

    public function testStringInputShowsExistingValueOnFirstEdit(): void
    {
        $entity = (new FieldTestEntity())->setName('Cube Right Standard');
        $this->persist($entity);

        /** @var StringField $component */
        $component = $this->mounted(StringField::class, $entity, 'name');
        $component->activateEditing();

        $html = $this->renderStringField($component);

        $this->assertStringContainsString('value="Cube Right Standard"', $html);
    }

    private function renderStringField(StringField $component): string
    {
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        return trim($twig->render(
            '@KachnitelEntityComponents/components/field/StringField.html.twig',
            [
                'this'         => $component,
                'editMode'     => $component->editMode,
                'formMode'     => $component->formMode,
                'errorMessage' => $component->errorMessage,
                'saveSuccess'  => $component->saveSuccess,
                'value'        => $component->readValue(),
                'attributes'   => new ComponentAttributes([], $twig->getRuntime(EscaperRuntime::class)),
            ]
        ));
    }

    // ── Hook contract ─────────────────────────────────────────────────────────

    private function probe(): HookProbeField
    {
        $accessor = PropertyAccess::createPropertyAccessor();

        return new HookProbeField(
            $this->em,
            $accessor,
            new DefaultEditabilityResolver($accessor),
            Validation::createValidator(),
        );
    }

    private function legacy(): LegacyField
    {
        $accessor = PropertyAccess::createPropertyAccessor();

        return new LegacyField(
            $this->em,
            $accessor,
            new DefaultEditabilityResolver($accessor),
            Validation::createValidator(),
        );
    }

    public function testHookIsNotCalledOnMountInDisplayMode(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $probe = $this->probe();
        $probe->mount($entity, 'name');

        $this->assertSame(0, $probe->loads);
    }

    public function testHookIsCalledOnMountWhenAlreadyInEditMode(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $probe           = $this->probe();
        $probe->editMode = true;
        $probe->mount($entity, 'name');

        $this->assertSame(1, $probe->loads);
        $this->assertSame('x', $probe->seenAtLoad);
    }

    public function testHookIsCalledOnMountWhenSubclassOptsIn(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $probe        = $this->probe();
        $probe->eager = true;
        $probe->mount($entity, 'name');

        $this->assertSame(1, $probe->loads);
    }

    public function testHookIsCalledOnActivateWhenEditable(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $probe = $this->probe();
        $probe->mount($entity, 'name');
        $probe->activateEditing();

        $this->assertTrue($probe->editMode);
        $this->assertSame(1, $probe->loads);
    }

    public function testHookIsNotCalledOnActivateWhenNotEditable(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $probe = $this->probe();
        $probe->mount($entity, 'id'); // no setter → canEdit() false
        $probe->activateEditing();

        $this->assertFalse($probe->editMode);
        $this->assertSame(0, $probe->loads);
    }

    public function testHookRunsAfterEntityRefreshOnCancel(): void
    {
        $entity = (new FieldTestEntity())->setName('Persisted');
        $this->persist($entity);

        $probe = $this->probe();
        $probe->mount($entity, 'name');
        $probe->activateEditing();

        $entity->setName('Dirty'); // unsaved in-memory change
        $probe->cancelEdit();

        $this->assertSame(2, $probe->loads);
        $this->assertSame('Persisted', $probe->seenAtLoad, 'Hook must see the refreshed entity, not the dirty one');
        $this->assertFalse($probe->editMode);
    }

    public function testSubclassWithoutHookKeepsWorking(): void
    {
        $entity = (new FieldTestEntity())->setName('x');
        $this->persist($entity);

        $legacy = $this->legacy();
        $legacy->mount($entity, 'name');
        $legacy->activateEditing();

        $this->assertTrue($legacy->editMode);

        $legacy->cancelEdit();

        $this->assertFalse($legacy->editMode);
    }
}

// ── Local fixtures ────────────────────────────────────────────────────────────

/**
 * Records loadEditState() invocations and what the entity looked like at that moment.
 */
final class HookProbeField extends AbstractEditableField
{
    public int $loads        = 0;
    public mixed $seenAtLoad = null;
    public bool $eager       = false;

    protected function loadEditState(): void
    {
        ++$this->loads;
        $this->seenAtLoad = $this->readValue();
    }

    protected function shouldLoadEditStateOnMount(): bool
    {
        return $this->eager || parent::shouldLoadEditStateOnMount();
    }
}

/**
 * Pre-hook style subclass: implements neither loadEditState() nor shouldLoadEditStateOnMount().
 */
final class LegacyField extends AbstractEditableField {}
