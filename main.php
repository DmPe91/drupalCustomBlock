<?php

/**
 * Implements hook_preprocess_page().
 */
function my_theme_preprocess_page(&$variables) {
  // Получаем стандартный заголовок страницы (тот, что в h1).
  $request = \Drupal::request();
  $route_match = \Drupal::routeMatch();
  $route = $route_match->getRouteObject();
  $parameters = $route_match->getParameters();
  $title_resolver = \Drupal::service('title_resolver');
  
  try {
    $page_title = $title_resolver->getTitle($request, $route, $parameters);
  } catch (\Exception $e) {
    // Fallback: если что-то пошло не так, пробуем через глобальный заголовок.
    $page_title = \Drupal::service('page_title')->getTitle();
  }

  // Сохраняем в статическую переменную для использования в блоках.
  drupal_static('my_theme_page_title', $page_title ?? '');
}

/**
 * Implements hook_preprocess_block().
 */
function my_theme_preprocess_block(&$variables) {
  $block_id = $variables['elements']['#id'] ?? '';
  
  // Список наших баннеров.
  $banner_ids = [
    'my_theme_bannerfosdlyavnutrennikhstranic',
    'my_theme_bannerfosdlyaglavnoystranicynapravleniya',
    'my_theme_bannerfosdlyaglavnoystrvnicyperevozimykhgruzov',
  ];

  // ---------- 1. Обработка баннеров ----------
  if (in_array($block_id, $banner_ids)) {
    drupal_static('my_theme_banner_present', TRUE);

    // Получаем заголовок страницы (для fallback)
    $page_title = drupal_static('my_theme_page_title', '');

    $node = \Drupal::routeMatch()->getParameter('node');
    $term = \Drupal::routeMatch()->getParameter('taxonomy_term');
    $entity = $node ?: $term;

    // Функция для поиска первого непустого поля из списка
    $getFirstNonEmptyField = function ($entity, array $field_names) {
      if (!$entity) {
        return NULL;
      }
      
      foreach ($field_names as $field_name) {
        if ($entity->hasField($field_name) && !$entity->get($field_name)->isEmpty()) {
          return $entity->get($field_name);
        }
      }
      
      return NULL;
    };

    // ----- Заголовок (только для материалов, где есть поля в/из) -----
    if ($entity) {
      $v = '';
      $iz = '';
      
      $v_field = $getFirstNonEmptyField($entity, [
        'field_zagolovok_v',
        'field_zagolovok_v2',
        'field_zagolovok_v3',
        'field_zagolovok_v4'
      ]);
      
      if ($v_field) {
        $v = trim($v_field->value ?? '');
      }
      
      $iz_field = $getFirstNonEmptyField($entity, [
        'field_zagolovok_iz',
        'field_zagolovok_iz2',
        'field_zagolovok_iz3',
        'field_zagolovok_iz4'
      ]);
      
      if ($iz_field) {
        $iz = trim($iz_field->value ?? '');
      }

      $v_filled = !empty($v);
      $iz_filled = !empty($iz);

      if ($v_filled && $iz_filled) {
        $new_title = t('Перевозка грузов в @v и из @iz', ['@v' => $v, '@iz' => $iz]);
      } elseif ($v_filled) {
        $new_title = t('Перевозка грузов в @v', ['@v' => $v]);
      } elseif ($iz_filled) {
        $new_title = t('Перевозка грузов из @iz', ['@iz' => $iz]);
      } else {
        $new_title = $page_title ?: t('Наши услуги');
      }
    } else {
      $new_title = $page_title ?: t('Наши услуги');
    }

    // Подмена заголовка в баннере
    if (isset($variables['content']['field_custom_title_inner_banner'])) {
      $field = &$variables['content']['field_custom_title_inner_banner'];
      
      if (isset($field[0]['#text'])) {
        $field[0]['#text'] = $new_title;
      } elseif (isset($field[0]['#context']['value'])) {
        $field[0]['#context']['value'] = $new_title;
      } else {
        $field = [
          '#type' => 'markup',
          '#markup' => $new_title
        ];
      }
    }

    // ----- 2. Фоновое изображение (Media) -----
    $bg_field_names = [
      'field_inner_banner_background',
      'field_inner_banner_background2',
      'field_inner_banner_background3',
      'field_inner_banner_background4',
    ];
    
    $bg_field = $getFirstNonEmptyField($entity, $bg_field_names);
    
    if ($bg_field) {
      $media_id = $bg_field->target_id;
      
      if ($media_id) {
        $media = \Drupal\media\Entity\Media::load($media_id);
        
        if ($media) {
          $render_media = \Drupal::entityTypeManager()
            ->getViewBuilder('media')
            ->view($media, 'default');
          
          $variables['content']['field_inner_banner_background'] = $render_media;
        }
      }
    }

    // ----- 3. Плашка над заголовком -----
    $plashka_field_names = [
      'field_plashka_nad_zagolovkom',
      'field_plashka_nad_zagolovkom2',
      'field_plashka_nad_zagolovkom3',
      'field_plashka_nad_zagolovkom4',
    ];
    
    $plashka_field = $getFirstNonEmptyField($entity, $plashka_field_names);
    
    if ($plashka_field) {
      $plashka = $plashka_field->value;
      
      if (!empty($plashka)) {
        $variables['content']['field_plashka_nad_zagolovkom'] = [
          '#type' => 'html_tag',
          '#tag' => 'div',
          '#value' => $plashka,
          '#attributes' => ['class' => ['plashka']],
        ];
      }
    }

    // ----- 4. Виды перевозок (multiple, до 3 значений) -----
    $vidy_field_names = [
      'field_field_vidy_perevozok',
      'field_field_vidy_perevozok2',
      'field_field_vidy_perevozok3',
      'field_field_vidy_perevozok4',
    ];
    
    $vidy_field = $getFirstNonEmptyField($entity, $vidy_field_names);
    
    if ($vidy_field) {
      $items = $vidy_field->getValue();
      $render_items = [];
      
      foreach ($items as $item) {
        if (!empty($item['value'])) {
          $render_items[] = [
            '#markup' => check_markup($item['value'], $item['format'] ?? 'full_html')
          ];
        }
      }
      
      if (!empty($render_items)) {
        $variables['content']['field_vidy_perevozok'] = [
          '#theme' => 'item_list',
          '#items' => $render_items,
          '#attributes' => ['class' => ['vidy-perevozok']],
        ];
      }
    }

    // ----- 5. Преимущества (цифры) -----
    $priem_field_names = [
      'field_field_priemushchestva_cifr',
      'field_field_priemushchestva_2',
      'field_field_priemushchestva_3',
      'field_field_priemushchestva_4',
    ];
    
    $priem_field = $getFirstNonEmptyField($entity, $priem_field_names);
    
    if ($priem_field) {
      $items = $priem_field->getValue();
      $render_items = [];
      
      foreach ($items as $item) {
        if (!empty($item['value'])) {
          $render_items[] = [
            '#markup' => check_markup($item['value'], $item['format'] ?? 'full_html')
          ];
        }
      }
      
      if (!empty($render_items)) {
        $variables['content']['field_priemushchestva_cifry'] = [
          '#theme' => 'item_list',
          '#items' => $render_items,
          '#attributes' => ['class' => ['priemushchestva']],
        ];
      }
    }

    // ----- 6. Текстовый блок (body) -----
    $text_field_names = [
      'field_tekst_v_bloke_bannera',
      'field_tekst_v_bloke_bannera2',
      'field_tekst_v_bloke_bannera3',
      'field_tekst_v_bloke_bannera4',
    ];
    
    $text_field = $getFirstNonEmptyField($entity, $text_field_names);
    
    if ($text_field) {
      $item = $text_field->first();
      
      if ($item) {
        $text = $item->getValue();
        
        $rendered_text = [
          '#type' => 'processed_text',
          '#text' => $text['value'],
          '#format' => $text['format'] ?? 'full_html',
        ];
        
        $variables['content']['body'] = $rendered_text;
      }
    }

    return;
  }

  // ---------- 2. Скрытие стандартного h1 ----------
  if ($block_id === 'my_theme_page_title') {
    $banner_present = drupal_static('my_theme_banner_present', FALSE);
    
    if ($banner_present) {
      $variables['content'] = [];
      drupal_static('my_theme_banner_present', NULL);
    }
    
    return;
  }
}
