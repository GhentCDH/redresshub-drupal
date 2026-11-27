<?php

/**
 * @file
 * Deploy hooks (drush deploy): content changes that go with a release.
 */

declare(strict_types=1);

use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;

/**
 * The overviews of Uncharted, Examples and Moments ahead as a View paragraph.
 *
 * They were blocks shown on the URL of the page, so they disappeared when a
 * translation got a URL of its own. The pages are found by their English URL.
 */
function redresshub_site_deploy_overview_paragraphs(): string {
  $pages = [
    '/uncharted' => 'fragments:block',
    '/examples' => 'examples:block',
    '/moments-ahead' => 'events:block',
  ];
  $done = [];
  foreach ($pages as $alias => $view) {
    $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias, 'en');
    if (!preg_match('#^/node/(\d+)$#', $path, $match)) {
      $done[] = "$alias: page not found";
      continue;
    }
    $node = \Drupal::entityTypeManager()->getStorage('node')->load($match[1]);
    if (!$node instanceof NodeInterface || !$node->hasField('field_content')) {
      $done[] = "$alias: no page with paragraphs";
      continue;
    }
    foreach ($node->get('field_content')->referencedEntities() as $paragraph) {
      if ($paragraph->bundle() === 'view' && $paragraph->get('field_view')->value === $view) {
        $done[] = "$alias: already there";
        continue 2;
      }
    }
    $paragraph = Paragraph::create([
      'type' => 'view',
      'langcode' => $node->getUntranslated()->language()->getId(),
      'field_view' => $view,
    ]);
    foreach (array_keys($node->getTranslationLanguages(FALSE)) as $langcode) {
      $paragraph->addTranslation($langcode, ['field_view' => $view]);
    }
    $paragraph->save();
    $node->get('field_content')->appendItem($paragraph);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('The overview as a View paragraph instead of a block.');
    $node->save();
    $done[] = "$alias: added";
  }
  return implode('; ', $done);
}
