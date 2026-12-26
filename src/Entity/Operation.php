<?php
namespace Drupal\asso_compta\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * @ContentEntityType(
 *   id = "operation",
 *   label = @Translation("Opération comptable"),
 *   base_table = "operation",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *     "label" = "label",
 *     "uid" = "uid",
 *     "created" = "created",
 *     "changed" = "changed",
 *   },
 *   handlers = {
 *     "access" = "Drupal\Core\Entity\EntityAccessControlHandler",
 *   },
 *   links = {
 *     "edit-form" = "/admin/compta/operation/{operation}/edit",
 *   }
 * )
 */
class Operation extends ContentEntityBase {

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Libellé du paiement'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255);

    $fields['date_op'] = BaseFieldDefinition::create('datetime')
      ->setLabel(t('Date du règlement'))
      ->setRequired(TRUE)
      ->setSetting('datetime_type', 'date');

    $fields['montant_total'] = BaseFieldDefinition::create('decimal')
      ->setLabel(t('Montant total (€)'))
      ->setRequired(TRUE)
      ->setSetting('precision', 10)
      ->setSetting('scale', 2);

    $fields['mode_reglement'] = BaseFieldDefinition::create('list_string')
      ->setLabel(t('Mode de règlement'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', [
        'cheque' => 'Chèque',
        'especes' => 'Espèces',
        'virement' => 'Virement',
        'cb' => 'Carte Bancaire',
      ]);

    $fields['compte'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Compte'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler_settings', ['target_bundles' => ['comptes' => 'comptes']]);

    return $fields;
  }
}

