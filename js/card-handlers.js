document.addEventListener('DOMContentLoaded', function() {
    var $ = jQuery;
    var $cardsContainer = $('#slidecrafterreborn-cards');
    var cardCount = $cardsContainer.find('.card-field').length;

    $('#add-card').off('click').on('click', function(e) {
        e.preventDefault();
        console.log('Slide Crafter Reborn: Add card button clicked, current cardCount: ' + cardCount);
        if (cardCount >= 10) {
            alert(slidecrafterreborn_ajax.max_cards || 'Maximum 10 cards allowed.');
            return;
        }
        var newIndex = cardCount;
        cardCount++;
        var html = '<div class="card-field" style="margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;">' +
                   '<label for="slide-card-' + newIndex + '" style="display:block;color:#333;font-weight:600;margin-bottom:5px;">' + (slidecrafterreborn_ajax.card_label || 'Card %d HTML').replace('%d', newIndex + 1) + '</label>' +
                   '<textarea id="slide-card-' + newIndex + '" name="cards[]" style="width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;" placeholder="Enter HTML for card ' + (newIndex + 1) + ' (e.g., &lt;article class=&quot;card&quot;&gt;...&lt;/article&gt;)"></textarea>' +
                   '<button class="button remove-card" style="margin-top:5px;background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px;">' + (slidecrafterreborn_ajax.remove_card || 'Remove Card') + '</button>' +
                   '</div>';
        $cardsContainer.append(html);
        console.log('Slide Crafter Reborn: Card added, index: ' + newIndex + ', new cardCount: ' + cardCount);
    });

    $cardsContainer.off('click', '.remove-card').on('click', '.remove-card', function(e) {
        e.preventDefault();
        $(this).closest('.card-field').remove();
        cardCount = Math.max(1, cardCount - 1);
        console.log('Slide Crafter Reborn: Card removed, new cardCount: ' + cardCount);
    });
});