<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Tests\Field\Fixtures;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Target entity with NO name/label/title/value/code column.
 * Only `sku` and `description` are searchable text, so auto-detection falls back
 * to id-only and an explicit `searchFields` is required to find rows by text.
 * The displayed label (__toString) is built from both columns.
 */
#[ORM\Entity]
#[ORM\Table(name: 'field_test_catalog_item')]
class FieldTestCatalogItemEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private string $sku = '';

    #[ORM\Column(type: 'string', length: 255)]
    private string $description = '';

    public function __construct(string $sku = '', string $description = '')
    {
        $this->sku         = $sku;
        $this->description = $description;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function __toString(): string
    {
        return $this->sku . ' — ' . $this->description;
    }
}

/**
 * Owner with a ManyToOne and a ManyToMany pointing at FieldTestCatalogItemEntity.
 */
#[ORM\Entity]
#[ORM\Table(name: 'field_test_catalog_owner')]
class FieldTestCatalogOwnerEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: FieldTestCatalogItemEntity::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?FieldTestCatalogItemEntity $item = null;

    /** @var Collection<int, FieldTestCatalogItemEntity> */
    #[ORM\ManyToMany(targetEntity: FieldTestCatalogItemEntity::class)]
    #[ORM\JoinTable(name: 'field_test_catalog_owner_items')]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getItem(): ?FieldTestCatalogItemEntity
    {
        return $this->item;
    }

    public function setItem(?FieldTestCatalogItemEntity $item): self
    {
        $this->item = $item;

        return $this;
    }

    /** @return Collection<int, FieldTestCatalogItemEntity> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(FieldTestCatalogItemEntity $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
        }

        return $this;
    }

    public function removeItem(FieldTestCatalogItemEntity $item): self
    {
        $this->items->removeElement($item);

        return $this;
    }
}
