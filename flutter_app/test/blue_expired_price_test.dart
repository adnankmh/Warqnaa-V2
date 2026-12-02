import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:warqna_mobile/main.dart';
import 'r36_server_store_test.dart' show MemoryStoreApi;

void main() {
  test('a monthly offer expiring during confirmation cannot charge the higher price', () async {
    SharedPreferences.setMockInitialValues({});
    final api = MemoryStoreApi();
    final controller = AppController(api: api)..serverConnected = true;
    final item = products.firstWhere((p) => p.category == 'pasha');
    controller.syncServerStoreR36([{
      'key': item.id, 'price': 75, 'original_price': 100, 'discount_percent': 25,
      'offer_cadence': 'monthly', 'offer_ends_at': '2099-01-01T00:00:00Z',
    }]);
    final approved = controller.priceFor(item);
    expect(approved, 75);
    controller.serverStoreR36[item.id]!['offer_ends_at'] = '2020-01-01T00:00:00Z';
    expect(controller.storeDiscountR36(item.id), 0);
    expect(controller.priceFor(item), 100);
    expect(await controller.buy(item, confirmedPrice: approved), isFalse);
    expect(api.lastExpectedPrice, isNull);
    controller.dispose();
  });
}
