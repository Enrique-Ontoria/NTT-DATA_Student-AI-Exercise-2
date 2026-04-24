<?php

namespace Drupal\exercise_2\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\exercise_2\Service\SupabaseClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Exercise 2 submission form.
 */
class Exercise2Form extends FormBase {

  /**
   * The Supabase client service.
   *
   * @var \Drupal\exercise_2\Service\SupabaseClient
   */
  protected $supabaseClient;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new Exercise2Form object.
   *
   * @param \Drupal\exercise_2\Service\SupabaseClient $supabase_client
   *   The Supabase client service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    SupabaseClient $supabase_client,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->supabaseClient = $supabase_client;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('exercise_2.supabase_client'),
      $container->get('logger.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'exercise_2_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    // Disable native HTML5 validation to use custom JavaScript validation.
    $form['#attributes'] = [
      'novalidate' => 'novalidate',
      'autocomplete' => 'off',
    ];

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Título'),
      '#required' => TRUE,
      '#required_error' => $this->t('El título es obligatorio.'),
      '#maxlength' => 60,
      '#attributes' => [
        'minlength' => 5,
        'maxlength' => 60,
        'placeholder' => $this->t('Ej: Problema con acceso a la plataforma'),
      ],
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Descripción'),
      '#required' => TRUE,
      '#required_error' => $this->t('La descripción es obligatoria.'),
      '#rows' => 5,
      '#attributes' => [
        'minlength' => 20,
        'maxlength' => 500,
        'placeholder' => $this->t('Describe tu solicitud con el mayor detalle posible (mínimo 20 caracteres)'),
      ],
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Categoría'),
      '#required' => TRUE,
      '#required_error' => $this->t('La categoría es obligatoria.'),
      '#empty_option' => $this->t('- Selecciona una categoría -'),
      '#empty_value' => '',
      '#options' => [
        'bug' => $this->t('Error'),
        'feature' => $this->t('Solicitud de función'),
        'support' => $this->t('Soporte'),
        'other' => $this->t('Otro'),
      ],
    ];

    $form['priority'] = [
      '#type' => 'select',
      '#title' => $this->t('Prioridad'),
      '#required' => TRUE,
      '#required_error' => $this->t('La prioridad es obligatoria.'),
      '#options' => [
        1 => $this->t('1 - Crítica'),
        2 => $this->t('2 - Alta'),
        3 => $this->t('3 - Normal'),
        4 => $this->t('4 - Baja'),
        5 => $this->t('5 - Muy baja'),
      ],
      '#empty_option' => $this->t('- Selecciona una prioridad -'),
      '#empty_value' => '',
      '#description' => $this->t('Selecciona el nivel de urgencia (1 = más urgente, 5 = menos urgente)'),
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Correo electrónico'),
      '#required' => TRUE,
      '#required_error' => $this->t('El correo electrónico es obligatorio.'),
      '#element_validate' => [
        [$this, 'validateEmailField'],
      ],
      '#attributes' => [
        'placeholder' => $this->t('ejemplo@correo.com'),
      ],
    ];

    $form['my_submissions_link'] = [
      '#type' => 'markup',
      '#markup' => '<div class="my-submissions-link-wrapper"><a href="/exercise-2/my-submissions" id="my-submissions-link">' . $this->t('Ver mis envíos anteriores') . '</a></div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Enviar'),
      '#attributes' => [
        'class' => ['button--primary', 'js-submit-button'],
      ],
    ];

    $form['#attached']['library'][] = 'exercise_2/form-enhancement';


    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    // Validar título: 5-60 caracteres.
    $title = trim($form_state->getValue('title'));
    if (mb_strlen($title) < 5) {
      $form_state->setErrorByName('title', $this->t('El título debe tener al menos 5 caracteres.'));
    }
    if (mb_strlen($title) > 60) {
      $form_state->setErrorByName('title', $this->t('El título no puede exceder 60 caracteres.'));
    }

    // Validar descripción: 20-500 caracteres.
    $description = trim($form_state->getValue('description'));
    if (mb_strlen($description) < 20) {
      $form_state->setErrorByName('description', $this->t('La descripción debe tener al menos 20 caracteres.'));
    }
    if (mb_strlen($description) > 500) {
      $form_state->setErrorByName('description', $this->t('La descripción no puede exceder 500 caracteres.'));
    }

    // Validar email: formato válido.
    $email = trim($form_state->getValue('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('email', $this->t('Por favor, ingresa un correo electrónico válido.'));
    }

    // Validar prioridad: 1-5.
    $priority = (int) $form_state->getValue('priority');
    if ($priority < 1 || $priority > 5) {
      $form_state->setErrorByName('priority', $this->t('La prioridad debe estar entre 1 y 5.'));
    }
  }

  /**
 * Custom email validation to override default Drupal message.
 */
public function validateEmailField(array &$element, FormStateInterface $form_state, array &$form): void {
  $value = trim($element['#value']);

  if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
    $form_state->setError($element, $this->t('Por favor, ingresa un correo electrónico válido.'));
  }
}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $logger = $this->loggerFactory->get('exercise_2');

    // Prepare data for Supabase (NO UUID).
    $data = [
      'title' => trim($form_state->getValue('title')),
      'description' => trim($form_state->getValue('description')),
      'category' => $form_state->getValue('category'),
      'priority' => (int) $form_state->getValue('priority'),
      'email' => trim($form_state->getValue('email')),
    ];

    $table_name = $this->config('exercise_2.settings')->get('supabase.table_name') ?? 'submissions';

    try {
      // Attempt to submit to Supabase.
      $result = $this->supabaseClient->insert($table_name, $data);

      if (empty($result)) {
        throw new \RuntimeException('Empty response from Supabase');
      }

      $this->messenger()->addStatus(
        $this->t('Su formulario se envió correctamente.')
      );

      $logger->notice('Submission sent successfully: @email', [
        '@email' => $data['email'],
      ]);

      // Clear form.
      $form_state->setRebuild(FALSE);
    }
    catch (\RuntimeException $e) {
      $message = $e->getMessage();

      // Classify error type and show appropriate message.
      $user_message = $this->getErrorMessage($message);
      $this->messenger()->addError($user_message);

      // Log the full error details.
      $logger->error('Submission failed: @message', ['@message' => $message]);

      // Keep form values so user can retry.
      $form_state->setRebuild(TRUE);
    }
  }

  /**
   * Get user-friendly error message based on error type.
   *
   * @param string $error_message
   *   The technical error message from SupabaseClient.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   User-friendly error message.
   */
  protected function getErrorMessage(string $error_message) {
    // Check error prefix from SupabaseClient.
    if (strpos($error_message, 'CONFIG:') === 0) {
      return $this->t('El servicio no está configurado correctamente. Por favor, contacta al administrador.');
    }
    elseif (strpos($error_message, 'NETWORK:') === 0) {
      return $this->t('No se pudo conectar al servicio. Por favor, verifica tu conexión a Internet e inténtalo de nuevo.');
    }
    elseif (strpos($error_message, 'API:') === 0) {
      return $this->t('El servicio devolvió un error. Por favor, inténtalo de nuevo o contacta soporte si el problema persiste.');
    }

    // Generic fallback for any other errors.
    return $this->t('Hubo un error al enviar tus datos. Por favor, inténtalo de nuevo.');
  }

}
