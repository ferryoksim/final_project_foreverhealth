document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // 1. Mobile Sidebar Drawer Toggle
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('open');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
    }

    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // 2. Show / Hide Password Toggle
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Sembunyikan';
            } else {
                input.type = 'password';
                btn.textContent = 'Lihat';
            }
        });
    });

    // 3. Close Flash Alerts
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // 4. Live Instant Preview untuk Kalkulator Kalori (calculator.php)
    const calcForm = document.getElementById('calorieCalculatorForm');
    const livePreviewBox = document.getElementById('liveCalcPreview');
    if (calcForm && livePreviewBox) {
        const factors = {
            sedentary: 1.2,
            light: 1.375,
            moderate: 1.55,
            active: 1.725,
            very_active: 1.9
        };

        function updateLiveCalc() {
            const gender = calcForm.querySelector('[name="gender"]').value;
            const age = parseFloat(calcForm.querySelector('[name="age"]').value);
            const height = parseFloat(calcForm.querySelector('[name="height_cm"]').value);
            const weight = parseFloat(calcForm.querySelector('[name="weight_kg"]').value);
            const activity = calcForm.querySelector('[name="activity_level"]').value;
            const goal = calcForm.querySelector('[name="goal"]').value;

            if (!gender || isNaN(age) || isNaN(height) || isNaN(weight) || age < 10 || age > 100 || height < 50 || height > 250 || weight < 20 || weight > 300) {
                return;
            }

            const heightM = height / 100;
            const bmi = weight / (heightM * heightM);
            let bmiCat = 'Normal';
            if (bmi < 18.5) bmiCat = 'Kurus';
            else if (bmi < 25) bmiCat = 'Normal';
            else if (bmi < 30) bmiCat = 'Kelebihan Berat';
            else bmiCat = 'Obesitas';

            const baseBmr = (10 * weight) + (6.25 * height) - (5 * age);
            const bmr = gender === 'male' ? baseBmr + 5 : baseBmr - 161;
            const tdee = bmr * (factors[activity] || 1.2);

            let rawTarget = tdee;
            if (goal === 'lose') rawTarget = tdee - 500;
            else if (goal === 'gain') rawTarget = tdee + 500;

            const safeTarget = Math.max(1200, Math.round(rawTarget));

            const bmiEl = document.getElementById('prevBmi');
            const bmrEl = document.getElementById('prevBmr');
            const tdeeEl = document.getElementById('prevTdee');
            const targetEl = document.getElementById('prevTarget');

            if (bmiEl) bmiEl.textContent = bmi.toFixed(1) + ' (' + bmiCat + ')';
            if (bmrEl) bmrEl.textContent = Math.round(bmr).toLocaleString('id-ID') + ' kkal';
            if (tdeeEl) tdeeEl.textContent = Math.round(tdee).toLocaleString('id-ID') + ' kkal';
            if (targetEl) targetEl.textContent = safeTarget.toLocaleString('id-ID') + ' kkal/hari';
        }

        calcForm.querySelectorAll('input, select').forEach(function (el) {
            el.addEventListener('input', updateLiveCalc);
            el.addEventListener('change', updateLiveCalc);
        });
    }
});
