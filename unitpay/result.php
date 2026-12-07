<?
	define("NO_KEEP_STATISTIC", true);
	define("NOT_CHECK_PERMISSIONS", true);
	require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

	include(GetLangFileName(dirname(__FILE__)."/", "/payment.php"));

	class UnitPayMessage
	{
		function getMessage($message)
		{
			return json_encode(array(
				"result" => array(
					"message" => $message
				)
			));
		}

		function getError($message)
		{
			return json_encode(array(
				"error" => array(
					"message" => $message
				)
			));
		}
	}

	class UnitPaySignature
	{
		static function isCorrect($method, $params, $secretKey)
		{
			if (strlen($secretKey) == 0 || !is_array($params) || !isset($params['signature']) || !is_string($params['signature'])) {
				return false;
			}

			$signature = $params['signature'];
			unset($params['sign'], $params['signature'], $params[PHP_INT_MAX]);
			ksort($params);
			foreach ($params as $key => $value) {
				$params[$key] = is_scalar($value) ? $value : '';
			}
			$params[] = $secretKey;
			array_unshift($params, $method);

			$expected = hash('sha256', implode('{up}', $params));

			return function_exists('hash_equals') ? hash_equals($expected, $signature) : $expected === $signature;
		}
	}

	try {

		list($method, $params) = array($_GET['method'], $_GET['params']);


		$id = $params["account"];
		if(CModule::IncludeModule('sale')){
			$arOrder = CSaleOrder::GetByID($id);
			$sum = $arOrder["PRICE"];

			$currency = COption::GetOptionString('unitpay.paymodule', 'curr_'.$arOrder["LID"], '');
			if(strlen($currency)==0) {
				$currency = "RUB";
			}
			$projectId = COption::GetOptionString('unitpay.paymodule', 'numb_'.$arOrder["LID"], '');
			$secretKey = COption::GetOptionString('unitpay.paymodule', 'skey_'.$arOrder["LID"], '');

			if (!UnitPaySignature::isCorrect($method, $params, $secretKey)) {
				throw new InvalidArgumentException('Signature validation Error!');
			}

			if ((double)$params['orderSum'] != (double)$sum ||
				$params['orderCurrency'] != $currency ||
				$params['account'] != $id ||
				$params['projectId'] != $projectId)
			{
				throw new InvalidArgumentException('Order validation Error!');
			}


			if ($method  == 'check')  {
				print UnitPayMessage::getMessage('Check Success');
			} elseif ($method == 'pay') {
				CSaleOrder::PayOrder((int)$id, "Y");
				print UnitPayMessage::getMessage('Pay Success');

			}
		}

	} catch (Exception $e) {
    print UnitPayMessage::getError($e->getMessage());
}


?>
