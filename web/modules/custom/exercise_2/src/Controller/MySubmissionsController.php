<?php

namespace Drupal\exercise_2\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\exercise_2\Service\SupabaseClient;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for displaying user submissions.
 */
class MySubmissionsController extends ControllerBase {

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
   * Constructs a new MySubmissionsController object.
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
   * Displays user submissions filtered by email.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   A render array.
   */
  public function content(Request $request): array {
    $email = $request->query->get('email');
    $logger = $this->loggerFactory->get('exercise_2');

    // Build page structure.
    $build = [
      '#theme' => 'my_submissions',
      '#email' => $email,
      '#submissions' => [],
      '#supabase_enabled' => TRUE,
      '#error_message' => NULL,
      '#attached' => [
        'library' => [
          'exercise_2/my-submissions-styles',
        ],
      ],
    ];

    // If no email is provided, show form to enter email.
    if (empty($email)) {
      $build['#cache']['contexts'][] = 'url.query_args:email';
      return $build;
    }

    // Validate email format.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $build['#error_message'] = $this->t('Please enter a valid email address.');
      $build['#cache']['contexts'][] = 'url.query_args:email';
      return $build;
    }

    // Fetch submissions from Supabase.
    try {
      $table_name = $this->config('exercise_2.settings')->get('supabase.table_name') ?? 'submissions';

      $submissions = $this->supabaseClient->select($table_name, [
        'email' => $email,
        'order' => 'created_at.desc',
      ]);

      // Transform submissions to add Spanish category labels.
      foreach ($submissions as &$submission) {
        $submission['category_label'] = $this->getCategoryLabel($submission['category'] ?? '');
      }

      $build['#submissions'] = $submissions;

      $logger->info('Retrieved @count submissions for email: @email', [
        '@count' => count($submissions),
        '@email' => $email,
      ]);
    }
    catch (\RuntimeException $e) {
      $build['#error_message'] = $this->getErrorMessage($e->getMessage());
      $logger->error('Failed to retrieve submissions for @email: @message', [
        '@email' => $email,
        '@message' => $e->getMessage(),
      ]);
    }

    $build['#cache']['contexts'][] = 'url.query_args:email';
    $build['#cache']['max-age'] = 0;

    return $build;
  }

  /**
   * Returns the page title.
   *
   * @return string
   *   The page title.
   */
  public function getTitle(): string {
    return $this->t('My Submissions');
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
      return $this->t('El servicio no está configurado correctamente, porfavor contacte con el administrador.');
    }
    elseif (strpos($error_message, 'NETWORK:') === 0) {
      return $this->t('No se ha podido conectar con el servicio, Porfavor compruebe su conexión a Internet y vuelva a intentarlo');
    }
    elseif (strpos($error_message, 'API:') === 0) {
      return $this->t('El servicio devolvio un error, porfavor vuelva a intentarlo o contacte con soporte técnico');
    }

    // Generic fallback for any other errors.
    return $this->t('Ha ocurrido un error a la hora de enviar sus datos, porfavor vuelva a intentarlo.');
  }

  /**
   * Get Spanish label for category.
   *
   * @param string $category
   *   The category key from database.
   *
   * @return string
   *   The Spanish label for the category.
   */
  private function getCategoryLabel(string $category): string {
    $labels = [
      'bug' => 'Error',
      'feature' => 'Solicitud de función',
      'support' => 'Soporte',
      'other' => 'Otro',
    ];
    return $labels[$category] ?? $category;
  }

}
