$(document).ready(function() {
    // Валідація форм
    $('form').on('submit', function(e) {
        let valid = true;
        $(this).find('input[required]').each(function() {
            if (!$(this).val()) {
                valid = false;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        if (!valid) e.preventDefault();
    });

    // Стилі для карток
    $('.clickable-card').hover(
        function() { $(this).css('cursor', 'pointer').addClass('shadow'); },
        function() { $(this).css('cursor', 'default').removeClass('shadow'); }
    );
});

// Функція видалення з кошика
function removeFromCart(type, id) {
    console.log('Removing item - type: ' + type + ', id: ' + id); // Дебаг
    $.ajax({
        url: 'cart.php', // Перевірте, чи правильний шлях
        type: 'POST',
        data: { remove_from_cart: true, item_type: type, item_id: id },
        dataType: 'json',
        success: function(response) {
            console.log('AJAX Response:', response); // Дебаг
            if (response.status === 'success') {
                const key = type + '_' + id;
                $(`tr[data-key="${key}"]`).remove();
                updateTotal();
                if ($('#cart-table tbody tr').length === 1) { // Лише рядок "Загалом"
                    $('#cart-table').replaceWith('<p>Кошик порожній</p>');
                }
            } else {
                alert('Помилка: ' + (response.message || 'Невідома помилка'));
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText); // Дебаг
            alert('Помилка при видаленні з кошика. Перевірте консоль для деталей.');
        }
    });
}

// Функція оновлення загальної суми
function updateTotal() {
    let total = 0;
    let rowCount = 0;
    $('#cart-table tbody tr').each(function() {
        rowCount++;
        let priceText = $(this).find('td:nth-child(4)').text().replace(' грн', '').trim();
        let quantity = 1; // Фіксована кількість
        let price = parseFloat(priceText.replace(/\s/g, '').replace(',', '.')) || 0;
        let subtotal = price * quantity;
        if (!isNaN(subtotal)) {
            total += subtotal;
            $(this).find('.subtotal').text(subtotal.toString() + ' грн');
            console.log(`Row ${rowCount} subtotal: ${price} * ${quantity} = ${subtotal}`);
        } else {
            console.warn(`Row ${rowCount} invalid calculation: price=${priceText}, quantity=${quantity}`);
        }
    });
    $('#total').text(total.toString() + ' грн');
    console.log(`Total calculated from ${rowCount} rows: ${total}`);
}

// Функція додавання до кошика
function addToCart(type, id) {
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: { add_to_cart: true, item_type: type, item_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                location.reload(); // Оновлення сторінки
            } else {
                alert('Помилка: ' + (response.message || 'Невідома помилка'));
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            alert('Помилка при додаванні до кошика.');
        }
    });
}