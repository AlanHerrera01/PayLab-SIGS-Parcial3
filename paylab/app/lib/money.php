<?php
require_once __DIR__ . '/db.php';

function cents($amount)
{
    return (int) round(((float) str_replace(',', '.', $amount)) * 100);
}

function money($cents)
{
    return '$' . number_format(((int) $cents) / 100, 2, '.', ',');
}

function user_account($user_id)
{
    return fetch_one('SELECT * FROM accounts WHERE user_id = ?', array($user_id));
}

function create_transfer($from_user_id, $to_username, $amount_cents, $description)
{
    $from = user_account($from_user_id);
    $to_user = fetch_one('SELECT id, username FROM users WHERE username = ? AND status = "ACTIVE"', array($to_username));
    if (!$from || !$to_user) {
        throw new Exception('Cuenta destino no encontrada o inactiva.');
    }
    if ((int) $to_user['id'] === (int) $from_user_id) {
        throw new Exception('No puedes transferirte a la misma cuenta.');
    }
    $to = user_account($to_user['id']);
    if (!$to) {
        throw new Exception('La cuenta destino no tiene billetera activa.');
    }
    if ($amount_cents <= 0) {
        throw new Exception('El monto debe ser mayor a cero.');
    }
    if ((int) $from['balance_cents'] < $amount_cents) {
        throw new Exception('Saldo insuficiente.');
    }

    db()->beginTransaction();
    try {
        execute_sql('UPDATE accounts SET balance_cents = balance_cents - ? WHERE id = ?', array($amount_cents, $from['id']));
        execute_sql('UPDATE accounts SET balance_cents = balance_cents + ? WHERE id = ?', array($amount_cents, $to['id']));
        execute_sql('INSERT INTO transactions (from_account_id, to_account_id, type, amount_cents, description, status) VALUES (?, ?, "TRANSFER", ?, ?, "COMPLETED")', array($from['id'], $to['id'], $amount_cents, $description));
        db()->commit();
    } catch (Exception $e) {
        db()->rollBack();
        throw $e;
    }
}

function create_payment($user_id, $merchant, $amount_cents, $description)
{
    $account = user_account($user_id);
    if (!$account) {
        throw new Exception('No tienes una cuenta de pagos activa.');
    }
    if ($amount_cents <= 0) {
        throw new Exception('El monto debe ser mayor a cero.');
    }
    if ((int) $account['balance_cents'] < $amount_cents) {
        throw new Exception('Saldo insuficiente.');
    }
    db()->beginTransaction();
    try {
        execute_sql('UPDATE accounts SET balance_cents = balance_cents - ? WHERE id = ?', array($amount_cents, $account['id']));
        execute_sql('INSERT INTO transactions (from_account_id, merchant_name, type, amount_cents, description, status) VALUES (?, ?, "PAYMENT", ?, ?, "COMPLETED")', array($account['id'], $merchant, $amount_cents, $description));
        db()->commit();
    } catch (Exception $e) {
        db()->rollBack();
        throw $e;
    }
}

