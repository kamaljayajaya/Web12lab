<?php
class Form
{
    public static function artikel(string $judul = '', string $isi = ''): void
    {
        $e = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        echo '<form method="post">
            <input type="hidden" name="csrf" value="' . Auth::csrf() . '">
            <label>Judul</label><input type="text" name="judul" maxlength="200" value="' . $e($judul) . '" required>
            <label>Isi</label><textarea name="isi" required>' . $e($isi) . '</textarea>
            <button type="submit">Simpan</button>
        </form>';
    }
}
