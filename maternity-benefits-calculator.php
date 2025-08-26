<?php
/**
 * Plugin Name: Расчёт декретных пособий
 * Description: Калькулятор для расчёта декретных пособий согласно российскому законодательству
 * Plugin URI: https://github.com/RobertoBennett/maternity-benefits-calculator
 * Version: 1.0
 * Author: Robert Bennett
 * Text Domain: Calculation of maternity benefits
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

class MaternityBenefitsCalculator {
    
    // Константы для расчёта
    const DAYS_IN_PERIOD = 730;
    
    // Типы родов и количество дней
    const BIRTH_TYPES = [
        'normal' => ['name' => 'Обычные роды', 'days' => 140],
        'complicated' => ['name' => 'Осложнённые роды', 'days' => 156],
        'multiple' => ['name' => 'Многоплодная беременность', 'days' => 194]
    ];
    
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_shortcode('maternity_calculator', [$this, 'display_calculator']);
        add_action('wp_ajax_calculate_maternity_benefits', [$this, 'ajax_calculate']);
        add_action('wp_ajax_nopriv_calculate_maternity_benefits', [$this, 'ajax_calculate']);
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('maternity-calc-js', plugin_dir_url(__FILE__) . 'maternity-calc.js', ['jquery'], '1.0', true);
        wp_localize_script('maternity-calc-js', 'maternity_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('maternity_calc_nonce')
        ]);
        wp_enqueue_style('maternity-calc-css', plugin_dir_url(__FILE__) . 'maternity-calc.css', [], '1.0');
    }
    
    public function display_calculator($atts) {
        ob_start();
        ?>
        <div id="maternity-calculator" class="maternity-calc-container">
            <h3>Калькулятор декретных пособий</h3>
            <form id="maternity-calc-form">
                <div class="calc-row">
                    <label for="salary_year1">Заработок за первый расчётный год (руб.):</label>
                    <input type="number" id="salary_year1" name="salary_year1" step="0.01" min="0" required>
                </div>
                
                <div class="calc-row">
                    <label for="salary_year2">Заработок за второй расчётный год (руб.):</label>
                    <input type="number" id="salary_year2" name="salary_year2" step="0.01" min="0" required>
                </div>
                
                <div class="calc-row">
                    <label for="sick_days">Количество нетрудоспособных дней:</label>
                    <input type="number" id="sick_days" name="sick_days" min="0" max="730" value="0" required>
                </div>
                
                <div class="calc-row">
                    <label for="birth_type">Тип родов:</label>
                    <select id="birth_type" name="birth_type" required>
                        <?php foreach (self::BIRTH_TYPES as $key => $type): ?>
                            <option value="<?php echo $key; ?>"><?php echo $type['name']; ?> (<?php echo $type['days']; ?> дней)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="calc-row">
                    <button type="submit" class="calc-button">Рассчитать пособие</button>
                </div>
            </form>
            
            <div id="calc-result" class="calc-result" style="display: none;">
                <h4>Результат расчёта:</h4>
                <div id="result-content"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function ajax_calculate() {
        // Проверяем nonce
        if (!wp_verify_nonce($_POST['nonce'], 'maternity_calc_nonce')) {
            wp_die('Ошибка безопасности');
        }
        
        $salary_year1 = floatval($_POST['salary_year1']);
        $salary_year2 = floatval($_POST['salary_year2']);
        $sick_days = intval($_POST['sick_days']);
        $birth_type = sanitize_text_field($_POST['birth_type']);
        
        $result = $this->calculate_benefits($salary_year1, $salary_year2, $sick_days, $birth_type);
        
        wp_send_json_success($result);
    }
    
    private function calculate_benefits($salary_year1, $salary_year2, $sick_days, $birth_type) {
        // Проверяем корректность данных
        if ($sick_days > self::DAYS_IN_PERIOD) {
            return ['error' => 'Количество нетрудоспособных дней не может превышать 730'];
        }
        
        if (!isset(self::BIRTH_TYPES[$birth_type])) {
            return ['error' => 'Неверный тип родов'];
        }
        
        // Расчёт среднедневного заработка
        $total_salary = $salary_year1 + $salary_year2;
        $working_days = self::DAYS_IN_PERIOD - $sick_days;
        
        if ($working_days <= 0) {
            return ['error' => 'Количество рабочих дней должно быть больше 0'];
        }
        
        $average_daily_wage = $total_salary / $working_days;
        
        // Количество дней декретного отпуска
        $maternity_days = self::BIRTH_TYPES[$birth_type]['days'];
        
        // Итоговое пособие
        $total_benefit = $average_daily_wage * $maternity_days;
        
        return [
            'salary_year1' => number_format($salary_year1, 2, '.', ' '),
            'salary_year2' => number_format($salary_year2, 2, '.', ' '),
            'total_salary' => number_format($total_salary, 2, '.', ' '),
            'sick_days' => $sick_days,
            'working_days' => $working_days,
            'average_daily_wage' => number_format($average_daily_wage, 2, '.', ' '),
            'birth_type_name' => self::BIRTH_TYPES[$birth_type]['name'],
            'maternity_days' => $maternity_days,
            'total_benefit' => number_format($total_benefit, 2, '.', ' ')
        ];
    }
}

// Инициализация плагина

new MaternityBenefitsCalculator();
