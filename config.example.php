<?php
// Ei file ta copy kore config.php banao ebong nijer value bosao.
// config.php kokhono GitHub e upload koro na (.gitignore e ache).
// Password hash banate PHP hosting er terminal ba local PHP te chalao:
//   php -r "echo password_hash('tomar-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
// GitHub token: Fine-grained token, shudhu orvit-tools repo,
// permission: Contents -> Read and write. Onno kono permission dio na.

return [
    // Admin login password er hash (plain password na)
    'admin_password_hash' => 'PASTE_PASSWORD_HASH_HERE',

    // GitHub fine-grained token (shudhu server-side, public code e na)
    'github_token' => 'PASTE_GITHUB_TOKEN_HERE',
    'github_owner' => 'orvitbd',
    'github_repo'  => 'orvit-tools',
    'github_branch' => 'main',
    'storage_path' => 'storage.json',

    // Vercel e live site er URL (share link bananor jonno)
    'site_url' => 'https://your-project.vercel.app',
];
