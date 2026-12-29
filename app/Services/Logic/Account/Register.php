<?php
/**
 * @copyright Copyright (c) 2024 深圳市酷瓜软件有限公司
 * @license https://www.koogua.net/wuwei/lite-license
 * @link https://www.koogua.net
 */

namespace App\Services\Logic\Account;

use App\Library\Utils\Password as PasswordUtil;
use App\Models\Account as AccountModel;
use App\Services\Logic\Service as LogicService;
use App\Services\Verify as VerifyService;
use App\Validators\Account as AccountValidator;
use App\Validators\Verify as VerifyValidator;

class Register extends LogicService
{

    public function handle(): AccountModel
    {
        $post = $this->request->getPost();

        $accountValidator = new AccountValidator();

        $accountValidator->checkRegisterStatus();

        $data = [];

        $data['email'] = $accountValidator->checkEmail($post['email']);

        $accountValidator->checkIfEmailTaken($post['email']);

        $verifyValidator = new VerifyValidator();

        $verifyValidator->checkEmailCode($post['email'], $post['verify_code']);

        $password = $accountValidator->checkPassword($post['password']);

        $salt = PasswordUtil::salt();

        $data['password'] = PasswordUtil::hash($password, $salt);

        $data['salt'] = $salt;

        try {

            $this->db->begin();

            $account = new AccountModel();

            $account->assign($data);

            $account->create();

            $this->db->commit();

        } catch (\Exception $e) {

            $this->db->rollback();

            $logger = $this->getLogger();

            $logger->error('Register Account Exception: ' . kg_json_encode([
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'code' => $e->getCode(),
                    'message' => $e->getMessage(),
                ]));

            throw new \RuntimeException('sys.trans_rollback');
        }

        $verifyService = new VerifyService();

        $verifyService->deleteEmailCode($post['email']);

        return $account;
    }

}
