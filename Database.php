<?php
class Database
{
    private mysqli $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->conn->set_charset('utf8mb4');
    }

    private function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getAllArticles(): array
    {
        return $this->run('SELECT id, judul, isi FROM artikel ORDER BY id DESC')
            ->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getArticle(int $id): ?array
    {
        return $this->run('SELECT id, judul, isi FROM artikel WHERE id = ?', 'i', [$id])
            ->get_result()->fetch_assoc();
    }

    public function insertArticle(string $judul, string $isi): int
    {
        return $this->run('INSERT INTO artikel (judul, isi) VALUES (?, ?)', 'ss', [$judul, $isi])->insert_id;
    }

    public function updateArticle(int $id, string $judul, string $isi): void
    {
        $this->run('UPDATE artikel SET judul = ?, isi = ? WHERE id = ?', 'ssi', [$judul, $isi, $id]);
    }

    public function deleteArticle(int $id): int
    {
        return $this->run('DELETE FROM artikel WHERE id = ?', 'i', [$id])->affected_rows;
    }

      public function findUser(string $email): ?array
    {
        return $this->run('SELECT * FROM users WHERE email = ?', 's', [$email])
            ->get_result()->fetch_assoc();
    }
}
