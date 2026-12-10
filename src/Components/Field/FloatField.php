<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Inline-editable field for float/decimal properties.
 *
 * @example
 * ```twig
 * <twig:K:Entity:Field:Float :entity="product" property="price" />
 * ```
 */
#[AsLiveComponent('K:Entity:Field:Float', template: '@KachnitelEntityComponents/components/field/FloatField.html.twig')]
final class FloatField extends AbstractEditableField
{
    #[LiveProp(writable: true, hydrateWith: 'hydrateCurrentValue', dehydrateWith: 'dehydrateCurrentValue')]
    public ?float $currentValue = null;

    // ── Hydration ──────────────────────────────────────────────────────────────

    public function hydrateCurrentValue(mixed $data): ?float
    {
        return $data !== null ? (float) $data : null;
    }

    public function dehydrateCurrentValue(?float $value): ?float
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
        $raw                = $this->readValue();
        $this->currentValue = $raw !== null ? (float) $raw : null;
    }

    protected function persistEdit(): void
    {
        $this->writeValue($this->currentValue);
    }
}
