# Adopt the private function created during recovery on the first managed rollout.
import {
  to = yandex_function.php
  id = "d4e5vr24pma3gc7t38f6"
}

locals {
  php_archive = "${dirname(var.gate_zip_path)}/php.zip"
  php_digest  = filesha256(local.php_archive)
  php_tag     = "php-${substr(local.php_digest, 0, 16)}"
}

resource "yandex_function" "php" {
  folder_id         = var.foundation.folder_id
  name              = "${var.foundation.name_prefix}-php"
  labels            = local.labels
  runtime           = "php82"
  entrypoint        = "index.handleLabs"
  memory            = 128
  execution_timeout = "5"
  concurrency       = 1
  user_hash         = local.php_digest
  tags              = [local.php_tag]

  content {
    zip_filename = local.php_archive
  }

  lifecycle {
    prevent_destroy = true
  }
}

resource "yandex_function_iam_binding" "gate_invokes_php" {
  function_id = yandex_function.php.id
  role        = "functions.functionInvoker"
  members     = ["serviceAccount:${var.foundation.gate_service_account_id}"]
}
