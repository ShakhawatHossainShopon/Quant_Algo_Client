<?php
declare(strict_types=1);

class Mt5Controller
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function account(): void
    {
        $snap = $this->db->getSnapshot();
        $account = !empty($snap['account_json']) ? json_decode($snap['account_json'], true) : null;
        if (!$account) {
            json_response(false, null, $snap['mt5_error'] ?? 'MT5 account not synced yet', 200);
        }
        json_response(true, $account, 'Account retrieved');
    }

    public function positions(): void
    {
        $snap = $this->db->getSnapshot();
        $positions = !empty($snap['positions_json']) ? json_decode($snap['positions_json'], true) : [];
        json_response(true, is_array($positions) ? $positions : [], 'Positions retrieved');
    }

    public function symbols(): void
    {
        $snap = $this->db->getSnapshot();
        $symbols = !empty($snap['symbols_json']) ? json_decode($snap['symbols_json'], true) : [];
        json_response(true, is_array($symbols) ? $symbols : [], 'Symbols retrieved');
    }

    public function createPosition(array $body): void
    {
        $symbol = trim((string)($body['symbol'] ?? ''));
        $side = strtoupper(trim((string)($body['side'] ?? ($body['type'] ?? ''))));
        $volume = (float)($body['volume'] ?? 0);
        $sl = isset($body['sl']) && $body['sl'] !== '' ? (float)$body['sl'] : null;
        $tp = isset($body['tp']) && $body['tp'] !== '' ? (float)$body['tp'] : null;
        $comment = trim((string)($body['comment'] ?? 'WebVPS'));

        if ($symbol === '' || !in_array($side, ['BUY', 'SELL'], true) || $volume <= 0) {
            json_response(false, null, 'Valid symbol, side (BUY/SELL), and positive volume are required', 400);
        }

        $cmd = $this->db->enqueueCommand('OPEN_TRADE', [
            'symbol' => $symbol,
            'side' => $side,
            'volume' => $volume,
            'sl' => $sl,
            'tp' => $tp,
            'comment' => substr($comment, 0, 31),
        ]);

        json_response(true, ['command' => $cmd], "Trade command queued (#{$cmd['id']}) — executing on laptop VPS within ~3s");
    }

    public function closePosition(array $body): void
    {
        $ticket = (int)($body['ticket'] ?? 0);
        if ($ticket <= 0) {
            json_response(false, null, 'Valid position ticket is required', 400);
        }

        $cmd = $this->db->enqueueCommand('CLOSE_TRADE', ['ticket' => $ticket]);
        json_response(true, ['command' => $cmd], "Close command queued (#{$cmd['id']}) for position #{$ticket}");
    }
}
