<?php

/*
 * This file is part of Numbers Framework.
 *
 * (c) Volodymyr Volynets <volodymyr.volynets@gmail.com>
 *
 * This source file is subject to the Apache 2.0 license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Numbers\Backend\Crypt\JWT;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Object\Error\UserException;
use Object\Content\Messages;
use Firebase\JWT\ExpiredException;

#[\AllowDynamicProperties]
class Base
{
    /**
     * Crypt link
     *
     * @var string
     */
    public $crypt_link;

    /**
     * JWT type
     *
     * @var string|null
     */
    public string|null $jwt_type = null;

    /**
     * JWT key
     *
     * @var string|null
     */
    public string|null $jwt_key = null;

    /**
     * JWT pair private
     *
     * @var string|null
     */
    public string|null $jwt_pair_private = null;

    /**
     * JWT pair private
     *
     * @var string|null
     */
    public string|null $jwt_pair_public = null;

    /**
     * Constructing
     *
     * @param string $crypt_link
     * @param array $options
     */
    public function __construct(string $crypt_link, array $options = [])
    {
        $this->crypt_link = $crypt_link;
        $this->jwt_type = $options['jwt_type'] ?? 'key';
        if ($this->jwt_type == 'key') {
            if (empty($options['jwt_key'])) {
                throw new \Exception('JWT Key!');
            }
            $this->jwt_key = $options['jwt_key'];
        } elseif ($this->jwt_type == 'pair') {
            if (empty($options['jwt_pair_private'])) {
                throw new \Exception('JWT Pair Private!');
            }
            if (empty($options['jwt_pair_public'])) {
                throw new \Exception('JWT Pair Public!');
            }
            $this->jwt_pair_private = file_get_contents($options['jwt_pair_private']);
            $this->jwt_pair_public = file_get_contents($options['jwt_pair_public']);
        }
    }

    /**
     * JWT encode (standalone)
     *
     * @param array $payload
     * @param array $options
     * @return string
     */
    public function jwtEncodeStandalone(array $payload, array $options = []): string
    {
        if ($this->jwt_type == 'pair') {
            return JWT::encode($payload, $this->jwt_pair_private, 'RS256');
        } else {
            return JWT::encode($payload, $this->jwt_key, 'HS256');
        }
    }

    /**
     * JWT decode (standalone)
     *
     * @param string $token
     * @param array $options
     * @return array[]|array{data: array, error: array, success: bool}
     */
    public function jwtDecodeStandalone(string $token, array $options = []): array
    {
        $result = [
            'success' => false,
            'error' => [],
            'data' => [],
            'expired' => false,
        ];
        try {
            if ($this->jwt_type == 'pair') {
                $decoded = JWT::decode($token, new Key($this->jwt_pair_public, 'RS256'));
            } else {
                $decoded = JWT::decode($token, new Key($this->jwt_key, 'HS256'));
            }
            $result['data'] = json_decode(json_encode($decoded), true);
            $result['success'] = true;
        } catch (ExpiredException $e) {
            $result['error'][] = $e->getMessage();
            $result['expired'] = true;
        } catch (\Exception $e) {
            $result['error'][] = $e->getMessage();
        }
        return $result;
    }

    /**
     * JWT verify (standalone)
     *
     * @param string $token
     * @param array $tokens - this checks aud parameter
     * @param array $options
     * @throws UserException
     * @return array|array{data: array, error: array, success: bool}
     */
    public function jwtVerifyStandalone(string $token, array $tokens, array $options = []): array
    {
        if (empty($token)) {
            throw new UserException(Messages::TOKEN_EXPIRED);
        } else {
            $token_data = $this->jwtDecodeStandalone($token, $options);
            if ($token_data['success'] == false) {
                throw new UserException(implode(', ', $token_data['error']));
            } else {
                $found = false;
                foreach ($tokens as $v) {
                    if (in_array($v, $token_data['data']['aud'] ?? [])) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    throw new UserException(loc('NF.Messages.UnknownAudience', 'Unknown audience!'));
                }
            }
            return $token_data;
        }
    }
}
