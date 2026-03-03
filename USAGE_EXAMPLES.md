# Feature Toggles - Usage Examples

## Example 1: Basic Feature Check in a Module/Theme

```php
<?php
// In a template or custom module code

$featureService = \Drupal::service('hefmart_flag.feature_toggle_service');

if ($featureService->isEnabled('new_checkout_flow')) {
  // Use new checkout implementation
  $checkout_form = new NewCheckoutForm();
} else {
  // Fall back to legacy checkout
  $checkout_form = new LegacyCheckoutForm();
}
```

## Example 2: Admin-Only Feature

```php
<?php
// In a custom module hook or controller

$featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
$current_user = \Drupal::currentUser();

// Only show admin panel if feature is enabled AND user is admin
if ($featureService->isEnabled('admin_dashboard_beta') && $current_user->hasRole('administrator')) {
  // Show beta admin dashboard
} else {
  // Show standard admin dashboard
}
```

## Example 3: A/B Testing Feature Rollout

```php
<?php
// In a service that processes orders

class OrderProcessor {
  
  public function processOrder(Order $order) {
    $featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
    
    // Gradually roll out new payment processor
    if ($featureService->isEnabled('new_payment_processor')) {
      $processor = new NewPaymentProcessor();
    } else {
      $processor = new LegacyPaymentProcessor();
    }
    
    return $processor->process($order);
  }
}
```

## Example 4: Creating Toggles via Drush for Deployment

```bash
#!/bin/bash
# deploy-toggles.sh

# Enable experimental search feature
drush hefmart_flag:toggle-create experimental_search "Experimental Search" \
  --description="New ML-powered search interface" \
  --state=0

# Enable beta reporting dashboard
drush hefmart_flag:toggle-create beta_reports "Beta Reports Dashboard" \
  --description="New analytics and reporting interface" \
  --state=1

# Enable maintenance mode feature
drush hefmart_flag:toggle-create maintenance_mode "Maintenance Mode" \
  --description="Show maintenance page to non-admins" \
  --state=0

# Verify all toggles were created
drush hefmart_flag:toggle-list
```

## Example 5: Programmatic Toggle Management

```php
<?php
// In a custom module or service

use Drupal\hefmart_flag\Service\FeatureToggleService;

class FeatureManager {
  
  protected $toggleService;
  
  public function __construct(FeatureToggleService $toggleService) {
    $this->toggleService = $toggleService;
  }
  
  /**
   * Enable a feature gradually (manual gradual rollout).
   */
  public function enableFeatureGradually($toggle_key) {
    $toggle = $this->toggleService->getToggleByKey($toggle_key);
    
    if ($toggle) {
      // Update description to track when enabled
      $this->toggleService->updateToggle($toggle['id'], [
        'description' => $toggle['description'] . ' [Enabled on ' . date('Y-m-d H:i:s') . ']',
      ]);
      
      // Enable the feature
      $this->toggleService->enable($toggle['id']);
      
      \Drupal::logger('feature_manager')->info('Feature @key enabled', ['@key' => $toggle_key]);
      return true;
    }
    
    return false;
  }
  
  /**
   * Get feature status for API response.
   */
  public function getFeatureStatus() {
    $status = [];
    
    foreach ($this->toggleService->getAllToggles() as $toggle) {
      $status[$toggle['toggle_key']] = [
        'enabled' => (bool) $toggle['state'],
        'title' => $toggle['title'],
      ];
    }
    
    return $status;
  }
}
```

## Example 6: Feature Dependent Configuration

```php
<?php
// In a hook_form_alter implementation

function my_module_form_alter(&$form, FormStateInterface $form_state, $form_id) {
  $featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
  
  // Only show advanced settings if feature is enabled
  if (!$featureService->isEnabled('advanced_settings')) {
    unset($form['advanced_settings']);
  }
  
  // Show warning if experimental feature is enabled
  if ($featureService->isEnabled('experimental_features')) {
    \Drupal::messenger()->addWarning(
      t('Experimental features are currently enabled. Please report any issues.')
    );
  }
}
```

## Example 7: Cron Job Conditional Execution

```php
<?php
// In hook_cron

function my_module_cron() {
  $featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
  
  // Only run expensive operation if feature is enabled
  if ($featureService->isEnabled('advanced_analytics_processing')) {
    // Run expensive analytics processing
    my_module_process_analytics();
  }
  
  // Always run basic maintenance
  my_module_basic_maintenance();
}
```

## Example 8: API Response Differentiation

```php
<?php
// In a custom REST resource or API endpoint

class ProductResourceController {
  
  public function get($product_id) {
    $featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
    $product = Product::load($product_id);
    
    // Base response
    $response = [
      'id' => $product->id(),
      'name' => $product->getName(),
      'price' => $product->getPrice(),
    ];
    
    // Add recommendations if feature is enabled
    if ($featureService->isEnabled('product_recommendations')) {
      $response['recommendations'] = $this->getRecommendations($product);
    }
    
    // Add AI-powered description if feature is enabled
    if ($featureService->isEnabled('ai_descriptions')) {
      $response['ai_description'] = $this->generateAIDescription($product);
    }
    
    return new JsonResponse($response);
  }
}
```

## Example 9: Emergency Kill Switch

```php
<?php
// In a critical service that might need to be disabled

class PaymentGateway {
  
  protected $toggleService;
  
  public function __construct(FeatureToggleService $toggleService) {
    $this->toggleService = $toggleService;
  }
  
  public function processPayment(Payment $payment) {
    // Kill switch - disable payment processing if critical issue found
    if (!$this->toggleService->isEnabled('payment_processing')) {
      throw new PaymentException('Payment processing is temporarily disabled.');
    }
    
    // Process payment...
  }
}
```

## Example 10: Admin Dashboard Showing Active Features

```php
<?php
// In a dashboard controller

class DashboardController extends ControllerBase {
  
  public function buildDashboard() {
    $featureService = \Drupal::service('hefmart_flag.feature_toggle_service');
    
    $build['#markup'] = '<h2>Active Features</h2>';
    $build['features'] = [
      '#theme' => 'item_list',
      '#items' => [],
    ];
    
    // List all enabled features
    foreach ($featureService->getAllToggles() as $toggle) {
      if ($toggle['state']) {
        $build['features']['#items'][] = $toggle['title'] . ' - ' . $toggle['description'];
      }
    }
    
    return $build;
  }
}
```

## Installation & Deployment Workflow

### Initial Setup
```bash
# 1. Clear any caches
drush cache:rebuild

# 2. Run database updates (creates table)
drush updb

# 3. Verify database table
drush sql-cli
> SHOW TABLES LIKE 'hefmart_feature_toggles';

# 4. Create initial toggles
bash deploy-toggles.sh
```

### Local Development
```bash
# Create a feature toggle for development
drush hefmart_flag:toggle-create dev_mode "Development Mode" \
  --description="Enable development/debug features" --state=1

# Check in code
if ($service->isEnabled('dev_mode')) {
  // Show debug toolbar
}
```

### Staging/Production
```bash
# Create production toggles
drush hefmart_flag:toggle-create rate_limiting "API Rate Limiting" \
  --description="Enable rate limiting on public APIs" --state=1

# Verify creation
drush hefmart_flag:toggle-list
```

