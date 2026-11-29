<fieldset>
    <legend>Vai trò</legend>
    <div class="roles">
        <label><input type="radio" name="role" value="TEACHER" <?= ($old['role'] ?? '') === 'TEACHER' ? 'checked' : '' ?> required><span>Giáo viên</span></label>
        <label><input type="radio" name="role" value="STUDENT" <?= ($old['role'] ?? '') === 'STUDENT' ? 'checked' : '' ?> required><span>Học sinh</span></label>
    </div>
</fieldset>
