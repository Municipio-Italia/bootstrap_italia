<?php

declare(strict_types=1);

namespace Drupal\Tests\bootstrap_italia\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ThemeInstallerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Form\FormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Theme\ThemeInitializationInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the AGID form fields: templates of core elements and components.
 */
#[Group('bootstrap_italia')]
#[RunTestsInSeparateProcesses]
class FormFieldsTest extends KernelTestBase implements FormInterface {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'sdc', 'user', 'file', 'image'];

  /**
   * The elements of the form under test.
   *
   * @var array<string, array<string, mixed>>
   */
  protected array $formElements = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installConfig(['system']);
    $this->container->get(ThemeInstallerInterface::class)->install(['bootstrap_italia']);
    $theme = $this->container->get(ThemeInitializationInterface::class)->initTheme('bootstrap_italia');
    $this->container->get(ThemeManagerInterface::class)->setActiveTheme($theme);
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'bootstrap_italia_form_fields_test';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array<string, mixed>
   *   The form.
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    return $form + $this->formElements;
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * Checkboxes: toggles only where the form asks for them.
   */
  public function testToggle(): void {
    $xpath = $this->renderForm([
      'plain' => ['#type' => 'checkbox', '#title' => 'Plain'],
      'news' => [
        '#type' => 'checkbox',
        '#title' => 'News <em>weekly</em>',
        '#description' => Markup::create('Help'),
        '#required' => TRUE,
        '#bootstrap_italia_toggle' => TRUE,
      ],
      'days' => [
        '#type' => 'checkboxes',
        '#title' => 'Days',
        '#options' => ['mon' => 'Monday', 'tue' => 'Tuesday'],
        'mon' => ['#bootstrap_italia_toggle' => TRUE],
      ],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//div[contains(@class, "form-item-plain")]/input/following-sibling::label[.="Plain"]'));
    $this->assertSame(2, $this->countNodes($xpath, '//div[@class="toggles"]'));
    $item = '//div[contains(@class, "form-item-news") and contains(@class, "form-check") and contains(@class, "js-form-item")]';
    $label = $item . '/div[@class="toggles"]/label[@for="edit-news" and contains(@class, "form-required")]';
    $this->assertSame(1, $this->countNodes($xpath, $label . '/input[@id="edit-news" and @aria-describedby="edit-news--description"]/following-sibling::span[@class="lever"]'));
    $this->assertSame(1, $this->countNodes($xpath, $label . '/span/em[.="weekly"]'));
    $this->assertSame(1, $this->countNodes($xpath, $item . '//label'));
    $this->assertSame(1, $this->countNodes($xpath, $item . '/small[@id="edit-news--description"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//fieldset//div[@class="toggles"]/label[@for="edit-days-mon"]/input[@value="mon"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//fieldset//input[@value="tue"]/following-sibling::label'));
  }

  /**
   * Date and time: a fieldset with a legend and AGID fields.
   */
  public function testDatetime(): void {
    $xpath = $this->renderForm([
      'when' => [
        '#type' => 'datetime',
        '#title' => 'When',
        '#description' => Markup::create('Help'),
        '#required' => TRUE,
      ],
      'untitled' => ['#type' => 'datetime'],
    ]);
    $this->assertSame(0, $this->countNodes($xpath, '//h4'));
    $fieldset = '//fieldset[@aria-describedby="edit-when--description"]';
    $this->assertSame(1, $this->countNodes($xpath, $fieldset . '/legend[contains(@class, "form-required") and .="When"]'));
    $this->assertSame(1, $this->countNodes($xpath, $fieldset . '/small[@id="edit-when--description" and .="Help"]'));
    $this->assertSame(1, $this->countNodes($xpath, $fieldset . '/div[@id="edit-when"]//input[@type="date" and contains(@class, "form-control")]'));
    $this->assertSame(1, $this->countNodes($xpath, $fieldset . '//input[@type="time" and contains(@class, "form-control")]'));
    $this->assertSame(1, $this->countNodes($xpath, '//fieldset'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@id="edit-untitled"]//input[@type="date"]'));
  }

  /**
   * File fields: native, managed and managed with uploaded files.
   */
  public function testFileFields(): void {
    $file = File::create([
      'uri' => 'public://act.pdf',
      'filename' => 'act.pdf',
      'filemime' => 'application/pdf',
      'filesize' => 2048,
    ]);
    $file->setPermanent();
    $file->save();
    $fid = $file->id();

    $xpath = $this->renderForm([
      'native' => ['#type' => 'file', '#title' => 'Native'],
      'empty' => ['#type' => 'managed_file', '#title' => 'Empty'],
      'off' => ['#type' => 'managed_file', '#title' => 'Off', '#disabled' => TRUE],
      'many' => ['#type' => 'managed_file', '#title' => 'Many', '#multiple' => TRUE, '#default_value' => [$fid]],
      'single' => ['#type' => 'managed_file', '#title' => 'Single', '#default_value' => [$fid]],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//input[@type="file" and @id="edit-native" and contains(@class, "form-control") and contains(@class, "js-form-file")]'));
    $this->assertSame(1, $this->countNodes($xpath, '//label[@for="edit-native" and contains(@class, "active")]'));

    $empty = '//div[@id="edit-empty" and contains(@class, "js-form-managed-file")]';
    $this->assertSame(1, $this->countNodes($xpath, $empty . '/input[@type="file" and contains(@class, "js-form-file") and contains(@class, "upload") and not(contains(@class, "form-control"))]/following-sibling::*[1][self::label and @for="edit-empty-upload"]/span[.="Upload file"]'));
    $this->assertSame(1, $this->countNodes($xpath, $empty . '/input[@type="submit" and contains(@class, "js-hide")]'));
    $this->assertSame(1, $this->countNodes($xpath, $empty . '/input[@type="hidden" and @name="empty[fids]"]'));

    $this->assertSame(1, $this->countNodes($xpath, '//div[@id="edit-off"]/input[@type="file" and @disabled]/following-sibling::label[@class="opacity-50"]'));

    $single = '//div[@id="edit-single"]';
    $this->assertSame(0, $this->countNodes($xpath, $single . '//input[@type="file"]'));
    $this->assertSame(0, $this->countNodes($xpath, $single . '//label'));
    $this->assertSame(1, $this->countNodes($xpath, $single . '/ul[@class="upload-file-list"]/li[@class="upload-file success"]/p//a[contains(@href, "act.pdf")]'));
    $this->assertSame(1, $this->countNodes($xpath, $single . '//a[contains(@href, "act.pdf")]'));
    $this->assertSame(1, $this->countNodes($xpath, $single . '/input[@type="submit" and @value="Remove"]'));

    $many = '//div[@id="edit-many"]';
    $this->assertSame(1, $this->countNodes($xpath, $many . '/label/span[.="Upload files"]'));
    $this->assertSame(1, $this->countNodes($xpath, $many . '//div[contains(@class, "form-check")]/label//a[contains(@href, "act.pdf")]'));
  }

  /**
   * Image widget: preview, upload button and the rest printed once.
   */
  public function testImageWidget(): void {
    $xpath = $this->toXpath([
      '#theme' => 'image_widget',
      'preview' => ['#markup' => '<b>preview</b>'],
      'upload' => ['#type' => 'file', '#id' => 'photo', '#theme_wrappers' => [], '#name' => 'photo'],
      'other' => ['#markup' => '<i>other</i>'],
    ]);
    $root = '//div[contains(@class, "image-widget") and contains(@class, "js-form-managed-file")]';
    $this->assertSame(1, $this->countNodes($xpath, $root . '/b'));
    $this->assertSame(1, $this->countNodes($xpath, $root . '/input[@id="photo"]/following-sibling::*[1][self::label]'));
    $this->assertSame(1, $this->countNodes($xpath, $root . '/i'));
    $this->assertSame(1, $this->countNodes($xpath, '//input'));
  }

  /**
   * Transfer: lists, counters, ids and buttons.
   */
  public function testTransfer(): void {
    $xpath = $this->renderComponent('transfer', [
      'id' => 't',
      'source' => [
        'label' => 'Offices',
        'items' => [['label' => 'One', 'name' => 'o[]', 'value' => '0'], ['label' => 'Two']],
      ],
    ]);
    $source = '//div[@data-bs-transfer]//div[@class="it-transfer-wrapper source"]';
    $this->assertSame('2 items', $this->textOf($xpath, $source . '//label[@for="t-source-all"]/span[1]'));
    $this->assertSame('Offices', $this->textOf($xpath, $source . '//span[@class="descr"]'));
    $this->assertSame(1, $this->countNodes($xpath, $source . '//div[@class="transfer-group"]/div[@class="form-check"]/input[@id="t-source-1" and @name="o[]" and @value="0"]'));
    $this->assertSame(1, $this->countNodes($xpath, $source . '//input[@id="t-source-2" and not(@name) and not(@value)]'));
    $target = '//div[@class="it-transfer-wrapper target"]';
    $this->assertSame('Selected', $this->textOf($xpath, $target . '//span[@class="descr"]'));
    $this->assertSame(1, $this->countNodes($xpath, $target . '//input[@disabled]'));
    $this->assertSame(3, $this->countNodes($xpath, '//div[@class="it-transfer-buttons"]/a[@role="button" and @aria-label and @aria-disabled="true"]'));
  }

  /**
   * Upload: input, states of the files and gallery.
   */
  public function testUpload(): void {
    $xpath = $this->renderComponent('upload', [
      'id' => 'u',
      'name' => 'files[]',
      'multiple' => TRUE,
      'accept' => '.pdf',
      'files' => [
        ['name' => 'a.pdf', 'size' => '2 MB'],
        ['name' => 'b.pdf', 'status' => 'uploading', 'progress' => 33, 'button_attributes' => ['data-id' => '7']],
        ['name' => 'c.png', 'status' => 'error', 'image' => ['src' => '/c.png']],
      ],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//input[@type="file" and @id="u" and @class="upload" and @name="files[]" and @multiple and @accept=".pdf"]/following-sibling::*[1][self::label and @for="u"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//ul[@class="upload-file-list upload-file-list-image"]/li[@class="upload-file success"]/button[@disabled and @type="button"]'));
    $this->assertSame('Uploaded file: a.pdf 2 MB', $this->textOf($xpath, '//li[1]/p'));
    $this->assertSame(1, $this->countNodes($xpath, '//li[@class="upload-file uploading"]/div[@class="progress"]/div[@role="progressbar" and @aria-valuenow="33"]'));
    $this->assertSame('Cancel the upload of b.pdf', $this->textOf($xpath, '//li[2]/button[@data-id="7" and not(@disabled)]'));
    $this->assertSame('Image upload error: c.png', $this->textOf($xpath, '//li[@class="upload-file error"]/p'));
    $this->assertSame(1, $this->countNodes($xpath, '//li[3]/div[@class="upload-image"]/img[@src="/c.png"]'));

    $xpath = $this->renderComponent('upload', [
      'layout' => 'gallery',
      'disabled' => TRUE,
      'files' => [['name' => 'c.png', 'image' => ['src' => '/c.png']], ['name' => 'no-image']],
    ]);
    $this->assertSame(2, $this->countNodes($xpath, '//ul[@class="upload-pictures-wall"]/li'));
    $this->assertSame(1, $this->countNodes($xpath, '//li[2]/input[@class="upload pictures-wall" and @disabled]/following-sibling::label[@class="opacity-50"]/span[.="Upload photos"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//img[@alt="c.png"]'));
  }

  /**
   * Upload avatar and drag and drop: markup needed by the library, no form.
   */
  public function testUploadVariants(): void {
    $xpath = $this->renderComponent('upload-avatar', [
      'id' => 'a',
      'name' => 'picture',
      'size' => 'sm',
      'image' => ['src' => '/m.png', 'alt' => 'Mario'],
    ]);
    $avatar = '//div[@class="avatar-upload-wrapper size-sm"]/div[@class="avatar size-xxl avatar-upload"]';
    $this->assertSame(1, $this->countNodes($xpath, $avatar . '/img[@alt="Mario"]'));
    $this->assertSame(1, $this->countNodes($xpath, $avatar . '/div[@class="upload-avatar-container"]/input[@class="upload-avatar" and @name="picture" and @accept="image/*"]/following-sibling::*[1][self::label and @for="a"]'));
    $this->assertSame('Update the avatar photo', $this->textOf($xpath, '//label/span'));

    $xpath = $this->renderComponent('upload-dragdrop', ['id' => 'd', 'name' => 'doc']);
    $root = '//div[@class="upload-dragdrop" and @data-bs-upload-dragdrop]';
    $this->assertSame(1, $this->countNodes($xpath, $root . '//div[@class="upload-dragdrop-loading"]/div[@class="progress-donut" and @data-bs-progress-donut]'));
    $this->assertSame(1, $this->countNodes($xpath, $root . '//input[@class="upload-dragdrop-input" and @name="doc"]/following-sibling::*[1][self::label and @for="d"]'));

    $xpath = $this->renderComponent('upload-dragdrop', [
      'status' => 'success',
      'file' => ['name' => 'act.pdf', 'info' => 'PDF (2 MB)'],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="upload-dragdrop success"]//h5[.="act.pdf"]'));
    $this->assertSame(0, $this->countNodes($xpath, '//input'));
    $this->assertSame(0, $this->countNodes($xpath, '//form'));
  }

  /**
   * Autocomplete: plain input as fallback, configuration and library.
   */
  public function testAutocomplete(): void {
    $xpath = $this->renderComponent('autocomplete', [
      'id' => 'r',
      'name' => 'region',
      'label' => 'Region',
      'value' => 'Umbria',
      'required' => TRUE,
      'description' => 'Help',
      'options' => ['Toscana', "Valle d'Aosta", 'Umbria'],
    ]);
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="form-group"]/label[@for="r" and @class="active"]'));
    $this->assertSame(1, $this->countNodes($xpath, '//div[@class="autocomplete-wrapper"]/input[@id="r" and @name="region" and @value="Umbria" and @required and @aria-describedby="r--description"]'));
    $config = $this->textOf($xpath, '//div[@class="autocomplete-wrapper"]/@data-bootstrap-italia-autocomplete');
    $this->assertSame([
      'id' => 'r',
      'name' => 'region',
      'source' => ['Toscana', "Valle d'Aosta", 'Umbria'],
      'defaultValue' => 'Umbria',
      'minLength' => 0,
      'required' => TRUE,
      'description' => 'Help',
    ], json_decode($config, TRUE));
  }

  /**
   * Renders form elements as a real form.
   *
   * @param array<string, array<string, mixed>> $elements
   *   The elements.
   *
   * @return \DOMXPath
   *   The rendered form.
   */
  private function renderForm(array $elements): \DOMXPath {
    $this->formElements = $elements;
    return $this->toXpath($this->container->get(FormBuilderInterface::class)->getForm($this));
  }

  /**
   * Renders a component of the theme.
   *
   * @param string $name
   *   The component name, without the provider.
   * @param array<string, mixed> $props
   *   The component props.
   *
   * @return \DOMXPath
   *   The rendered markup.
   */
  private function renderComponent(string $name, array $props): \DOMXPath {
    $build = [
      '#type' => 'component',
      '#component' => 'bootstrap_italia:' . $name,
      '#props' => $props,
    ];
    return $this->toXpath($build);
  }

  /**
   * Renders a render array.
   *
   * @param array<string, mixed> $build
   *   The render array.
   *
   * @return \DOMXPath
   *   The rendered markup.
   */
  private function toXpath(array $build): \DOMXPath {
    $html = (string) $this->container->get(RendererInterface::class)->renderRoot($build);
    return new \DOMXPath(Html::load($html));
  }

  /**
   * Counts the nodes matching an expression.
   */
  private function countNodes(\DOMXPath $xpath, string $expression): int {
    $count = $xpath->evaluate('count(' . $expression . ')');
    $this->assertIsFloat($count);
    return (int) $count;
  }

  /**
   * Returns the normalized text of the first matching node.
   */
  private function textOf(\DOMXPath $xpath, string $expression): string {
    $text = $xpath->evaluate('normalize-space((' . $expression . ')[1])');
    $this->assertIsString($text);
    return $text;
  }

}
