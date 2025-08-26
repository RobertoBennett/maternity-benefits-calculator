jQuery(document).ready(function($) {
    $('#maternity-calc-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = {
            action: 'calculate_maternity_benefits',
            nonce: maternity_ajax.nonce,
            salary_year1: $('#salary_year1').val(),
            salary_year2: $('#salary_year2').val(),
            sick_days: $('#sick_days').val(),
            birth_type: $('#birth_type').val()
        };
        
        $.ajax({
            url: maternity_ajax.ajax_url,
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $('.calc-button').prop('disabled', true).text('Расчёт...');
            },
            success: function(response) {
                if (response.success) {
                    displayResult(response.data);
                } else {
                    alert('Ошибка: ' + response.data);
                }
            },
            error: function() {
                alert('Произошла ошибка при расчёте');
            },
            complete: function() {
                $('.calc-button').prop('disabled', false).text('Рассчитать пособие');
            }
        });
    });
    
    function displayResult(data) {
        if (data.error) {
            $('#result-content').html('<div class="error">' + data.error + '</div>');
        } else {
            var html = '<div class="result-details">';
            html += '<p><strong>Исходные данные:</strong></p>';
            html += '<ul>';
            html += '<li>Заработок за 1-й год: ' + data.salary_year1 + ' руб.</li>';
            html += '<li>Заработок за 2-й год: ' + data.salary_year2 + ' руб.</li>';
            html += '<li>Общий заработок: ' + data.total_salary + ' руб.</li>';
            html += '<li>Нетрудоспособные дни: ' + data.sick_days + '</li>';
            html += '<li>Рабочие дни: ' + data.working_days + '</li>';
            html += '</ul>';
            
            html += '<p><strong>Расчёт:</strong></p>';
            html += '<ul>';
            html += '<li>Среднедневной заработок: ' + data.average_daily_wage + ' руб.</li>';
            html += '<li>Тип родов: ' + data.birth_type_name + '</li>';
            html += '<li>Дней декретного отпуска: ' + data.maternity_days + '</li>';
            html += '</ul>';
            
            html += '<div class="final-result">';
            html += '<h4>Итоговое декретное пособие: ' + data.total_benefit + ' руб.</h4>';
            html += '</div>';
            html += '</div>';
            
            $('#result-content').html(html);
        }
        
        $('#calc-result').show();
        $('html, body').animate({
            scrollTop: $('#calc-result').offset().top
        }, 500);
    }
});