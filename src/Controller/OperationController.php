<?php

namespace Drupal\asso_compta\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Controller for operation pages.
 */
class OperationController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user')
    );
  }

  /**
   * Constructs a new OperationController object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, AccountInterface $current_user) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
  }

  /**
   * Displays a list of operations.
   */
  public function list() {
    $operations = $this->entityTypeManager->getStorage('operation')->loadMultiple();

    $build['operations'] = [
      '#theme' => 'operation_list',
      '#operations' => $operations,
    ];

    return $build;
  }

  /**
   * Displays a form to add a new operation.
   */
  public function add() {
    $operation = $this->entityTypeManager->getStorage('operation')->create([]);

    $form = $this->formBuilder()->getForm($operation);

    return $form;
  }

  /**
   * Displays a form to edit an existing operation.
   */
  public function edit($operation) {
    $operation = $this->entityTypeManager->getStorage('operation')->load($operation);

    if (!$operation) {
      return $this->redirect('asso_compta.operation.list');
    }

    $form = $this->formBuilder()->getForm($operation);

    return $form;
  }

}
