<?php

declare(strict_types=1);

namespace Kachnitel\EntityComponentsBundle\Tests\Components;

use Kachnitel\EntityComponentsBundle\Tests\Components\Fixtures\ComponentTestTag;
use Kachnitel\EntityComponentsBundle\Tests\Components\Fixtures\ComponentTestTaggableEntity;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Runtime\EscaperRuntime;

#[CoversNothing]
#[Group('component')]
#[Group('component-tag-manager')]
class TagManagerTemplateTest extends ComponentFunctionalTestCase
{
    public function testRemoveControlHasVisibleGlyphAndNoBootstrapDependency(): void
    {
        $tag    = new ComponentTestTag('php');
        $entity = new ComponentTestTaggableEntity('Article');
        $entity->addTag($tag);
        $this->em->persist($tag);
        $this->em->persist($entity);
        $this->em->flush();

        /** @var \Kachnitel\EntityComponentsBundle\Components\TagManager<ComponentTestTag> $component */
        $component = $this->factory->get('K:Entity:TagManager');
        $component->mount($entity, ComponentTestTag::class);

        /** @var \Twig\Environment $twig */
        $twig = static::getContainer()->get('twig');
        $html = $twig->render('@KachnitelEntityComponents/components/TagManager.html.twig', [
            'this'       => $component,
            'allTags'    => $component->getAllTags(),
            'tags'       => $component->getTags(),
            'attributes' => new ComponentAttributes([], $twig->getRuntime(EscaperRuntime::class)),
        ]);

        $this->assertMatchesRegularExpression('/removeTag"[^>]*>\s*✕\s*<\/button>/s', $html);
        $this->assertStringNotContainsString('btn-close', $html);
    }
}