// FILE: /app/views/enrollments/checkout.php
<div class="checkout-page">
    <div class="container">
        <h1>Checkout</h1>

        <div class="checkout-container">
            <div class="course-summary">
                <h2><?php echo htmlspecialchars($course['title']); ?></h2>
                <?php if ($course['subtitle']): ?>
                    <p><?php echo htmlspecialchars($course['subtitle']); ?></p>
                <?php endif; ?>

                <div class="price-summary">
                    <p>Price: <strong><?php
                        require_once __DIR__ . '/../../helpers/ContentHelper.php';
                        echo ContentHelper::formatCurrency($course['price_amount'], $course['price_currency']);
                    ?></strong></p>
                </div>
            </div>

            <div class="payment-form">
                <h3>Payment Information</h3>
                <p class="info">This is a simulated payment. Click the button below to complete enrollment.</p>

                <button id="payment-btn" onclick="processPayment(<?php echo $course['id']; ?>)" class="btn btn-primary btn-lg btn-block">
                    Complete Payment
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.checkout-container {
    max-width: 600px;
    margin: 2rem auto;
    background: white;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.course-summary {
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid #e5e7eb;
}

.price-summary {
    margin-top: 1rem;
    font-size: 1.25rem;
}

.info {
    background-color: #EEF2FF;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1rem;
}
</style>
