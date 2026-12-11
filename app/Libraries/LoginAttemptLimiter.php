<?php

namespace App\Libraries;

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Models\LoginModel;
use RuntimeException;

class LoginAttemptLimiter
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const POST_LOCKOUT_MAX_FAILED_ATTEMPTS = 3;
    public const LOCKOUT_SECONDS = 30;
    public const WINDOW_SECONDS = 15 * 60;
    public const LOCKOUT_MESSAGE = 'Too many unsuccessful sign-in attempts.';
    private const LOCKOUT_MARKER_ID_TYPE = 'portal_lockout';

    /**
     * @return list<array{id: int|string, ip_address: string, user_agent: ?string, id_type: string, identifier: string, date: string, success: int|string}>
     */
    public function recentSecurityEvents(int $limit = 200, array $filters = []): array
    {
        $limit = max(1, min(1000, $limit));
        $builder = model(LoginModel::class)
            ->builder()
            ->select('id, ip_address, user_agent, id_type, identifier, date, success')
            ->where('success', 0)
            ->orderBy('id', 'DESC')
            ->limit($limit);

        $from = trim((string) ($filters['date_from'] ?? ''));
        $to = trim((string) ($filters['date_to'] ?? ''));
        $username = trim((string) ($filters['username'] ?? ''));
        $ipAddress = trim((string) ($filters['ip_address'] ?? ''));

        if ($from !== '') {
            $builder->where('date >=', $from . ' 00:00:00');
        }

        if ($to !== '') {
            $builder->where('date <=', $to . ' 23:59:59');
        }

        if ($username !== '') {
            $builder->like('LOWER(identifier)', strtolower($username));
        }

        if ($ipAddress !== '') {
            $builder->like('ip_address', $ipAddress);
        }

        return $builder->get()->getResultArray();
    }

    public function lockoutExpiresAt(string $username, string $ipAddress): ?int
    {
        $username = strtolower($username);
        $now = Time::now();
        $cutoff = $now->subSeconds(self::WINDOW_SECONDS)->toDateTimeString();
        $marker = $this->latestLogin(self::LOCKOUT_MARKER_ID_TYPE, $username, $ipAddress);
        $threshold = self::MAX_FAILED_ATTEMPTS;
        $boundaryId = 0;

        if ($marker !== null) {
            // Start a fresh, smaller retry allowance after each expired lockout.
            $threshold = self::POST_LOCKOUT_MAX_FAILED_ATTEMPTS;
            $boundaryId = (int) $marker['id'];
            $lockoutExpiresAt = Time::parse($marker['date'])->getTimestamp() + self::LOCKOUT_SECONDS;

            if ($lockoutExpiresAt > $now->getTimestamp()) {
                return $lockoutExpiresAt;
            }

            $cutoff = max($cutoff, Time::parse($marker['date'])->addSeconds(self::LOCKOUT_SECONDS)->toDateTimeString());
        }

        $successfulLogin = $this->latestLogin(Session::ID_TYPE_USERNAME, $username, $ipAddress, true);
        if ($successfulLogin !== null && (int) $successfulLogin['id'] > $boundaryId) {
            $boundaryId = (int) $successfulLogin['id'];
            $cutoff = max($cutoff, $successfulLogin['date']);
        }

        $summary = model(LoginModel::class)
            ->builder()
            ->selectCount('id', 'failed_attempts')
            ->where('id_type', Session::ID_TYPE_USERNAME)
            ->where('LOWER(identifier)', $username)
            ->where('ip_address', $ipAddress)
            ->where('success', 0)
            ->where('date >=', $cutoff)
            ->where('id >', $boundaryId)
            ->get()
            ->getRowArray();

        if ((int) $summary['failed_attempts'] < $threshold) {
            return null;
        }

        model(LoginModel::class)->recordLoginAttempt(
            self::LOCKOUT_MARKER_ID_TYPE,
            $username,
            false,
            $ipAddress,
        );

        $marker = $this->latestLogin(self::LOCKOUT_MARKER_ID_TYPE, $username, $ipAddress);

        if ($marker === null) {
            throw new RuntimeException('Unable to persist the login lockout marker.');
        }

        return Time::parse($marker['date'])->getTimestamp() + self::LOCKOUT_SECONDS;
    }

    /**
     * @return array{id: int|string, date: string}|null
     */
    private function latestLogin(string $idType, string $username, string $ipAddress, ?bool $success = null): ?array
    {
        $builder = model(LoginModel::class)
            ->builder()
            ->select('id, date')
            ->where('id_type', $idType)
            ->where('LOWER(identifier)', $username)
            ->where('ip_address', $ipAddress);

        if ($success !== null) {
            $builder->where('success', (int) $success);
        }

        $login = $builder
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        return $login === null ? null : $login;
    }
}
