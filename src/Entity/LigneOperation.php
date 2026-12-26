<?php
namespace Drupal\asso_compta\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * @ContentEntityType(
 *   id = "ligne_operation",
 *   label = @Translation("Ligne d'opération (Ventilation)"),
 *   base_table = "ligne_operation",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *   },
 * )
 */
class LigneOperation extends ContentEntityBase {

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['operation_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Opération parente'))
      ->setSetting('target_type', 'operation')
      ->setRequired(TRUE);

    $fields['sens'] = BaseFieldDefinition::create('list_string')
      ->setLabel(t('Sens'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', ['recette' => 'Recette', 'depense' => 'Dépense']);

    $fields['categorie'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Catégorie'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler_settings', ['target_bundles' => ['categories' => 'categories']]);

    $fields['montant_ventile'] = BaseFieldDefinition::create('decimal')
      ->setLabel(t('Montant ventilé (€)'))
      ->setRequired(TRUE)
      ->setSetting('precision', 10)
      ->setSetting('scale', 2);

    return $fields;
  }
}

