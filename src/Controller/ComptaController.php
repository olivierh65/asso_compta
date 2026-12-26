<?php

namespace Drupal\asso_compta\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;

/**
 *
 */
class ComptaController extends ControllerBase {

  protected $entityTypeManager;

  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   *
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   *
   */
  public function listOperations() {
    $op_storage = $this->entityTypeManager->getStorage('operation');
    $ligne_storage = $this->entityTypeManager->getStorage('ligne_operation');
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');

    $ops = $op_storage->loadMultiple();

    // Grouper par Mode de règlement.
    $grouped_ops = [];
    foreach ($ops as $op) {
      $mode = $op->get('mode_reglement')->value;
      $grouped_ops[$mode][] = $op;
    }

    $build = [];

    // Lien d'ajout.
    $build['add_link'] = [
      '#type' => 'link',
      '#title' => '+ Saisir une nouvelle opération',
      '#url' => Url::fromRoute('asso_compta.operation.add'),
      '#attributes' => ['class' => ['button', 'button--primary']],
    ];

    $modes_labels = [
      'cheque' => 'Chèques',
      'especes' => 'Espèces',
      'virement' => 'Virements',
      'cb' => 'Cartes Bancaires',
    ];

    foreach ($grouped_ops as $mode => $operations) {
      $total_mode = 0;
      $rows = [];

      foreach ($operations as $op) {
        $date = $op->get('date_op')->value;
        $montant = $op->get('montant_total')->value;
        $total_mode += $montant;

        // Récupérer le détail des ventilations pour affichage.
        $lignes = $ligne_storage->loadByProperties(['operation_id' => $op->id()]);
        $cats = [];
        foreach ($lignes as $ligne) {
          $term = $term_storage->load($ligne->get('categorie')->target_id);
          $cats[] = $term ? $term->label() . ' (' . $ligne->get('montant_ventile')->value . '€)' : '';
        }

        $rows[] = [
          'date' => $date,
          'label' => $op->get('label')->value,
          'ventilation' => implode('<br>', $cats),
          'montant' => number_format($montant, 2, ',', ' ') . ' €',
          'actions' => [
            'data' => [
              '#type' => 'link',
              '#title' => 'Éditer',
              '#url' => Url::fromRoute('asso_compta.operation.edit', ['operation' => $op->id()]),
              '#attributes' => ['class' => ['button']],
            ],
          ],
        ];
      }

      $build[$mode] = [
        '#type' => 'fieldset',
        '#title' => $modes_labels[$mode] ?? $mode . ' (Total: ' . number_format($total_mode, 2, ',', ' ') . ' €)',
        'table' => [
          '#type' => 'table',
          '#header' => ['Date', 'Libellé', 'Ventilation', 'Montant Total', 'Actions'],
          '#rows' => $rows,
          '#empty' => 'Aucune opération.',
        ],
      ];
    }

    return $build;
  }

}
