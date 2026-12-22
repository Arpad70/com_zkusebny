/**
 * Zkušebny Component JavaScript
 * Handles form validation and OneSignal integration
 */

// Form validation enhancements
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reservation-form');
    
    if (form) {
        // Add custom validation
        form.addEventListener('submit', function(e) {
            const slotStart = document.getElementById('jform_slot_start');
            const paidHours = document.getElementById('jform_paid_hours');
            
            if (slotStart && slotStart.value) {
                const selectedDate = new Date(slotStart.value);
                const now = new Date();
                
                if (selectedDate < now) {
                    alert('Nelze rezervovat čas v minulosti!');
                    e.preventDefault();
                    return false;
                }
            }
            
            if (paidHours && (paidHours.value < 1 || paidHours.value > 8)) {
                alert('Počet hodin musí být mezi 1-8!');
                e.preventDefault();
                return false;
            }
        });
    }
    
    // Cancel confirmation
    const cancelButtons = document.querySelectorAll('a[href*="cancel"]');
    cancelButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!confirm('Opravdu chcete zrušit tuto rezervaci?')) {
                e.preventDefault();
                return false;
            }
        });
    });
});

// OneSignal Integration Helper
window.ZkusebnyOneSignal = {
    init: function(appId) {
        if (typeof OneSignal !== 'undefined') {
            OneSignal.push(function() {
                OneSignal.init({
                    appId: appId,
                    allowLocalhostAsSecureOrigin: true
                });
                
                OneSignal.getUserId().then(function(playerId) {
                    if (playerId) {
                        ZkusebnyOneSignal.registerPlayer(playerId);
                    }
                });
            });
        }
    },
    
    registerPlayer: function(playerId) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', '/index.php?option=com_zkusebny&task=push.register&format=json');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                console.log('OneSignal player registered successfully');
            }
        };
        xhr.send('player_id=' + encodeURIComponent(playerId));
    }
};