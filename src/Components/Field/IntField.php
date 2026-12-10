<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Inline-editable field for integer properties.
 *
 * @example
 * ```twig
 * <twig:K:Entity:Field:Int :entity="product" property="stock" />
 * ```
 */
#[AsLiveComponent('K:Entity:Field:Int', template: '@KachnitelEntityComponents/components/field/IntField.html.twig')]
final class IntField extends AbstractEditableField
{
    #[LiveProp(writable: true, hydrateWith: 'hydrateCurrentValue', dehydrateWith: 'dehydrateCurrentValue')]
    public ?int $currentValue = null;

    // ── Hydration ──────────────────────────────────────────────────────────────

    public function hydrateCurrentValue(mixed $data): ?int
    {
        return $data !== null ? (int) $data : null;
    }

    public function dehydrateCurrentValue(?int $value): ?int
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
        $this->currentValue = $raw !== null ? (int) $raw : null;
    }

    protected function persistEdit(): void
    {
        $this->writeValue($this->currentValue);
    }
}
