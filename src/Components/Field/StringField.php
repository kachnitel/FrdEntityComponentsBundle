<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Components\Field;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Inline-editable field for string/text properties.
 *
 * $currentValue is loaded lazily: on mount only when editMode is already true, and
 * otherwise when the user activates editing. In display mode the template uses
 * readValue() via #[ExposeInTemplate('value')] on the base class.
 *
 * @example
 * ```twig
 * <twig:K:Entity:Field:String :entity="user" property="name" />
 * ```
 */
#[AsLiveComponent('K:Entity:Field:String', template: '@KachnitelEntityComponents/components/field/StringField.html.twig')]
final class StringField extends AbstractEditableField
{
    #[LiveProp(writable: true, hydrateWith: 'hydrateCurrentValue', dehydrateWith: 'dehydrateCurrentValue')]
    public ?string $currentValue = null;

    // ── Hydration ──────────────────────────────────────────────────────────────

    public function hydrateCurrentValue(mixed $data): ?string
    {
        return $data !== null ? (string) $data : null;
    }

    public function dehydrateCurrentValue(?string $value): ?string
    {
        return $value;
    }

    // ── Template methods ───────────────────────────────────────────────────────

    protected function loadEditState(): void
    {
        $raw                = $this->readValue();
        $this->currentValue = $raw !== null ? (string) $raw : null;
    }

    protected function persistEdit(): void
    {
        $this->writeValue($this->currentValue);
    }
}
