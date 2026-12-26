<?php

namespace Drupal\asso_compta\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Class OperationForm.
 */
class OperationForm extends FormBase {

  protected $entityTypeManager;

  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Creates a new instance of the form.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   *
   */
  public function getFormId() {
    return 'asso_compta_operation_form';
  }

  /**
   *
   */
  public function buildForm(array $form, FormStateInterface $form_state, $operation = NULL) {
    $operation_storage = $this->entityTypeManager->getStorage('operation');
    $ligne_storage = $this->entityTypeManager->getStorage('ligne_operation');

    $form['#tree'] = TRUE;
    // On stocke l'ID de l'opération si on est en édition.
    $op_id = is_object($operation) ? $operation->id() : NULL;
    $form['op_id'] = ['#type' => 'value', '#value' => $op_id];

    // Champs de l'entité Operation.
    $form['label'] = [
      '#type' => 'textfield',
      '#title' => 'Libellé du paiement',
      '#required' => TRUE,
      '#default_value' => $op_id ? $operation->get('label')->value : '',
    ];

    $date_value = $op_id ? new DrupalDateTime($operation->get('date_op')->value) : new DrupalDateTime();
    $form['date_op'] = [
      '#type' => 'date',
      '#title' => 'Date du règlement',
      '#required' => TRUE,
      '#default_value' => $date_value->format('Y-m-d'),
    ];

    $form['montant_total'] = [
      '#type' => 'number',
      '#title' => 'Montant total (€)',
      '#step' => '0.01',
      '#required' => TRUE,
      '#default_value' => $op_id ? $operation->get('montant_total')->value : '',
    ];

    $form['mode_reglement'] = [
      '#type' => 'select',
      '#title' => 'Mode de règlement',
      '#options' => [
        'cheque' => 'Chèque',
        'especes' => 'Espèces',
        'virement' => 'Virement',
        'cb' => 'Carte Bancaire',
      ],
      '#required' => TRUE,
      '#default_value' => $op_id ? $operation->get('mode_reglement')->value : 'especes',
    ];

    $comptes = $this->getTerms('comptes');
    $form['compte'] = [
      '#type' => 'select',
      '#title' => 'Compte',
      '#options' => $comptes,
      '#required' => TRUE,
      '#default_value' => $op_id ? $operation->get('compte')->target_id : '',
    ];

    // --- GESTION DE LA VENTILATION ---
    $form['ventilation'] = [
      '#type' => 'fieldset',
      '#title' => 'Ventilation analytique',
      '#prefix' => '<div id="ventilation-wrapper">',
      '#suffix' => '</div>',
    ];

    $num_lignes = $form_state->get('num_lignes');
    if ($num_lignes === NULL) {
      $lignes = $op_id ? $ligne_storage->loadByProperties(['operation_id' => $op_id]) : [];
      $num_lignes = $op_id ? count($lignes) : 1;
      $form_state->set('num_lignes', $num_lignes);
    }

    $categories = $this->getTerms('categories');

    for ($i = 0; $i < $num_lignes; $i++) {
      $form['ventilation'][$i] = [
        '#type' => 'fieldset',
        '#attributes' => ['style' => 'display:flex; gap:10px; align-items:flex-end;'],
      ];

      // Charger les valeurs par défaut si édition.
      $default_sens = '';
      $default_cat = '';
      $default_montant = '';
      if ($op_id) {
        $lignes = $ligne_storage->loadByProperties(['operation_id' => $op_id]);
        $ligne = array_values($lignes)[$i] ?? NULL;
        if ($ligne) {
          $default_sens = $ligne->get('sens')->value;
          $default_cat = $ligne->get('categorie')->target_id;
          $default_montant = $ligne->get('montant_ventile')->value;
        }
      }

      $form['ventilation'][$i]['sens'] = [
        '#type' => 'select',
        '#title' => 'Sens',
        '#options' => ['recette' => 'Recette', 'depense' => 'Dépense'],
        '#default_value' => $default_sens,
      ];
      $form['ventilation'][$i]['categorie'] = [
        '#type' => 'select',
        '#title' => 'Catégorie',
        '#options' => $categories,
        '#default_value' => $default_cat,
      ];
      $form['ventilation'][$i]['montant_ventile'] = [
        '#type' => 'number',
        '#title' => 'Montant',
        '#step' => '0.01',
        '#default_value' => $default_montant,
      ];
    }

    $form['ventilation']['add_line'] = [
      '#type' => 'submit',
      '#value' => '+ Ajouter une ligne',
      '#submit' => ['::addLineCallback'],
      '#ajax' => [
        'callback' => '::ajaxAddLineCallback',
        'wrapper' => 'ventilation-wrapper',
      ],
      '#limit_validation_errors' => [],
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => 'Enregistrer l\'opération',
    ];

    return $form;
  }

  /**
   *
   */
  public function addLineCallback(array &$form, FormStateInterface $form_state) {
    $num_lignes = $form_state->get('num_lignes');
    $form_state->set('num_lignes', $num_lignes + 1);
    $form_state->setRebuild();
  }

  /**
   *
   */
  public function ajaxAddLineCallback(array &$form, FormStateInterface $form_state) {
    return $form['ventilation'];
  }

  /**
   *
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $op_storage = $this->entityTypeManager->getStorage('operation');
    $ligne_storage = $this->entityTypeManager->getStorage('ligne_operation');

    // 1. Sauvegarder ou Mettre à jour l'Opération
    $op_data = [
      'label' => $values['label'],
      'date_op' => $values['date_op'],
      'montant_total' => $values['montant_total'],
      'mode_reglement' => $values['mode_reglement'],
      'compte' => $values['compte'],
      'uid' => $this->currentUser()->id(),
    ];

    if (!empty($values['op_id'])) {
      $operation = $op_storage->load($values['op_id']);
      foreach ($op_data as $key => $val) {
        $operation->set($key, $val);
      }
      // Supprimer les anciennes lignes pour les recréer proprement.
      $old_lignes = $ligne_storage->loadByProperties(['operation_id' => $operation->id()]);
      $ligne_storage->delete($old_lignes);
    }
    else {
      $operation = $op_storage->create($op_data);
    }
    $operation->save();

    // 2. Sauvegarder les Lignes de Ventilation
    if (isset($values['ventilation'])) {
      foreach ($values['ventilation'] as $i => $ligne_data) {
        if (is_array($ligne_data) && !empty($ligne_data['montant_ventile'])) {
          $ligne = $ligne_storage->create([
            'operation_id' => $operation->id(),
            'sens' => $ligne_data['sens'],
            'categorie' => $ligne_data['categorie'],
            'montant_ventile' => $ligne_data['montant_ventile'],
          ]);
          $ligne->save();
        }
      }
    }

    $this->messenger()->addMessage('Opération enregistrée avec succès.');
    $form_state->setRedirect('asso_compta.operation.list');
  }

  /**
   * Helper pour récupérer les termes de taxonomie.
   */
  protected function getTerms($vid) {
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree($vid);
    $options = [];
    foreach ($terms as $term) {
      $prefix = str_repeat('-', $term->depth);
      $options[$term->tid] = $prefix . ' ' . $term->name;
    }
    return $options;
  }

}
