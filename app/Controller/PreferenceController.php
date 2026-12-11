<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class PreferenceController
{
    /** @var Engine */
    private $app;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->halt(403, 'Vous devez être connecté pour consulter vos préférences.');
            return;
        }

        $preferences = $this->db->runQuery(
            'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?',
            [$userId]
        )->fetch(\PDO::FETCH_ASSOC);
        if ($preferences === null || $preferences === false) {
            $preferences = ['language' => 'fr', 'notifications_enabled' => 1];
        }

        $this->app->render('preferences/index', [
            'preferences' => $preferences,
            'csrf_token' => $this->csrfToken(),
            'saved' => isset($this->app->request()->query['saved']),
        ]);
    }

    public function update(): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->halt(403, 'Vous devez être connecté pour modifier vos préférences.');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->validCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            return;
        }

        $language = (string) ($data->language ?? 'fr');
        if (!in_array($language, ['fr', 'en'], true)) {
            $this->app->halt(400, 'Langue non prise en charge.');
            return;
        }

        $enabled = !empty($data->notifications_enabled) ? 1 : 0;
        $existing = $this->db->runQuery(
            'SELECT user_id FROM user_preferences WHERE user_id = ?',
            [$userId]
        )->fetch(\PDO::FETCH_ASSOC);
        $values = ['language' => $language, 'notifications_enabled' => $enabled];
        if ($existing === null || $existing === false) {
            $this->db->insert('user_preferences', ['user_id' => $userId] + $values);
        } else {
            $this->db->update('user_preferences', $values, 'user_id = ?', [$userId]);
        }

        $this->session->set('language', $language);
        $this->app->redirect('/preferences?saved=1');
    }

    private function currentUserId(): ?int
    {
        $userId = $this->session->get('user_id');
        return is_numeric($userId) ? (int) $userId : null;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('preferences_csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('preferences_csrf_token', $token);
        }
        return $token;
    }

    private function validCsrfToken(string $token): bool
    {
        $expected = $this->session->get('preferences_csrf_token');
        return is_string($expected) && hash_equals($expected, $token);
    }
}
