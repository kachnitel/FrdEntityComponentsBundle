<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Inline-editable field for boolean properties.
 *
 * ## Why ?bool instead of bool
 *
 * The hydrateWith/dehydrateWith pattern requires a null sentinel to signal
 * "uninitialized". A non-nullable bool cannot distinguish null (uninitialized)
 * from false (user unchecked). Using ?bool preserves that distinction while keeping
 * the LiveProp strictly single-typed. Templates should treat null the same as false.
 *
 * @example
 * ```twig
 * <twig:K:Entity:Field:Bool :entity="user" property="active" />
 * ```
 */
#[AsLiveComponent('K:Entity:Field:Bool', template: '@KachnitelEntityComponents/components/field/BoolField.html.twig')]
final class BoolField extends AbstractEditableField
{
    #[LiveProp(writable: true, hydrateWith: 'hydrateCurrentValue', dehydrateWith: 'dehydrateCurrentValue')]
    public ?bool $currentValue = null;

    // ── Hydration ──────────────────────────────────────────────────────────────

    public function hydrateCurrentValue(mixed $data): bool
    {
        return (bool) $data;
    }

    public function dehydrateCurrentValue(?bool $value): ?bool
    {
        return $value;
    }

    // ── Template methods ───────────────────────────────────────────────────────

    protected function shouldLoadEditStateOnMount(): bool
    {
        return true;
    }

    protected function loadEditState(): void
    {
        $this->currentValue = (bool) $this->readValue();
    }

    protected function persistEdit(): void
    {
        $this->writeValue($this->currentValue ?? false);
    }
}
