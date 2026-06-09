// Dashboard JavaScript functionality

document.addEventListener('DOMContentLoaded', function() {
    const clickBtn = document.getElementById('click-btn');
    const pointsDisplay = document.getElementById('points-display');
    const cooldownDisplay = document.getElementById('cooldown-display');
    const clickResult = document.getElementById('click-result');
    
    let cooldownTimer = null;
    let remainingCooldown = 0;
    
    // Check for active cooldown on page load
    const hasActiveCooldown = document.getElementById('has-active-cooldown').value === '1';
    const initialCooldown = parseInt(document.getElementById('remaining-cooldown').value) || 0;
    
    if (hasActiveCooldown && initialCooldown > 0) {
        console.log('Active cooldown detected on page load:', initialCooldown, 'seconds');
        remainingCooldown = initialCooldown;
        clickBtn.disabled = true;
        clickBtn.classList.add('loading');
        startCooldownTimer();
    }
    
    // Click button event handler
    clickBtn.addEventListener('click', function() {
        if (clickBtn.disabled) return;
        
        console.log('Button clicked, starting cooldown...');
        
        // Get CSRF token
        const csrfToken = document.querySelector('input[name="csrf_token"]');
        if (!csrfToken) {
            console.error('CSRF token not found!');
            showMessage('Security token missing. Please refresh the page.', 'error');
            return;
        }
        
        console.log('CSRF token found:', csrfToken.value);
        
        // Add loading state
        clickBtn.classList.add('loading');
        clickBtn.disabled = true;
        
        // Add click sound effect
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(400, audioContext.currentTime + 0.1);
            
            gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        } catch (e) {
            // Sound effect failed, continue anyway
        }
        
        // Send AJAX request
        fetch('dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'action': 'click',
                'csrf_token': csrfToken.value
            })
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                // Update points display with animation
                pointsDisplay.textContent = data.points;
                pointsDisplay.classList.add('points-updated');
                
                // Show success message based on points awarded
                const pointsAwarded = data.points_awarded || 10;
                if (pointsAwarded === 25) {
                    showMessage(`🎉 BONUS! +${pointsAwarded} points earned!`, 'success');
                } else {
                    showMessage(`Points earned! +${pointsAwarded} points`, 'success');
                }
                
                // Start cooldown
                remainingCooldown = 5;
                startCooldownTimer();
                
                console.log('Points earned, cooldown started');
                
                // Remove animation class after animation completes
                setTimeout(() => {
                    pointsDisplay.classList.remove('points-updated');
                }, 500);
                
            } else {
                console.log('Server returned error:', data.message);
                showMessage(data.message, 'error');
                clickBtn.disabled = false;
                clickBtn.classList.remove('loading');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showMessage('An error occurred. Please try again.', 'error');
            clickBtn.disabled = false;
            clickBtn.classList.remove('loading');
        });
    });
    
    // Cooldown timer function
    function startCooldownTimer() {
        // Clear existing timer
        if (cooldownTimer) {
            clearInterval(cooldownTimer);
        }
        
        // Create clock-like timer display
        cooldownDisplay.innerHTML = `
            <div class="timer-container active">
                <div class="timer-circle" id="timer-circle">
                    <div class="timer-text" id="cooldown-timer">${remainingCooldown}</div>
                </div>
            </div>
            <div class="timer-label">Cooldown Remaining</div>
        `;
        
        // Set initial progress for restored cooldown
        const timerCircle = document.getElementById('timer-circle');
        if (timerCircle) {
            const progress = ((5 - remainingCooldown) / 5) * 360;
            timerCircle.style.background = `conic-gradient(#dc3545 ${progress}deg, #e9ecef ${progress}deg)`;
        }
        
        // Start countdown
        cooldownTimer = setInterval(() => {
            remainingCooldown--;
            
            const cooldownElement = document.getElementById('cooldown-timer');
            const timerCircle = document.getElementById('timer-circle');
            
            if (cooldownElement) {
                cooldownElement.textContent = remainingCooldown;
            }
            
            // Update circular progress
            if (timerCircle) {
                const progress = ((5 - remainingCooldown) / 5) * 360;
                timerCircle.style.background = `conic-gradient(#dc3545 ${progress}deg, #e9ecef ${progress}deg)`;
            }
            
            if (remainingCooldown <= 0) {
                // Enable button and hide cooldown
                clickBtn.disabled = false;
                clickBtn.classList.remove('loading');
                cooldownDisplay.innerHTML = '';
                clearInterval(cooldownTimer);
                cooldownTimer = null;
                
                // Update tooltip
                clickBtn.title = 'Click to earn 1 point (5 second cooldown)';
                
                console.log('Button enabled after cooldown');
            }
        }, 1000);
    }
    
    // Show message function
    function showMessage(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        
        clickResult.innerHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Auto-hide success messages after 3 seconds
        if (type === 'success') {
            setTimeout(() => {
                const alert = clickResult.querySelector('.alert');
                if (alert) {
                    alert.remove();
                }
            }, 3000);
        }
    }
    
    // Add visual feedback for button press
    clickBtn.addEventListener('mousedown', function() {
        this.style.transform = 'scale(0.95)';
    });
    
    clickBtn.addEventListener('mouseup', function() {
        this.style.transform = 'scale(1)';
    });
    
    clickBtn.addEventListener('mouseleave', function() {
        this.style.transform = 'scale(1)';
    });
    
    // Keyboard support for accessibility
    document.addEventListener('keydown', function(event) {
        if (event.code === 'Space' && document.activeElement === clickBtn) {
            event.preventDefault();
            clickBtn.click();
        }
    });
    
    // Add tooltip for better UX
    if (clickBtn.disabled) {
        clickBtn.title = 'Please wait for cooldown to finish';
    } else {
        clickBtn.title = 'Click to earn 1 point (5 second cooldown)';
    }
    
    // Update tooltip when button state changes
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'disabled') {
                if (clickBtn.disabled) {
                    clickBtn.title = 'Please wait for cooldown to finish';
                } else {
                    clickBtn.title = 'Click to earn 1 point (5 second cooldown)';
                }
            }
        });
    });
    
    observer.observe(clickBtn, {
        attributes: true,
        attributeFilter: ['disabled']
    });
}); 