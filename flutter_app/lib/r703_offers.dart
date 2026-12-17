part of 'main.dart';

int blueSavings(AppController app, StoreProduct product) {
  final row = app.storeRowR36(product.id);
  if (row == null || app.storeDiscountR36(product.id) < 1) return 0;
  final original = int.tryParse(row['original_price']?.toString() ?? '') ?? 0;
  final saved = original - app.priceFor(product);
  return saved > 0 ? saved : 0;
}

class BlueOfferReceipt extends StatelessWidget {
  final AppController controller;
  final StoreProduct product;
  const BlueOfferReceipt({super.key, required this.controller, required this.product});

  @override
  Widget build(BuildContext context) {
    final row = controller.storeRowR36(product.id);
    final saved = blueSavings(controller, product);
    if (row == null || saved == 0) return const SizedBox.shrink();
    final ar = controller.localeCode == 'ar';
    final titles = row['offer_title'];
    final title = titles is Map ? titles[controller.localeCode]?.toString() : null;
    final end = DateTime.tryParse(row['offer_ends_at']?.toString() ?? '')?.toLocal();
    final price = controller.priceFor(product);
    return Container(
      padding: const EdgeInsets.all(14), margin: const EdgeInsets.symmetric(vertical: 8),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xff437bb9)),
        gradient: const LinearGradient(colors: [Color(0xff133866), Color(0xff092546)])),
      child: DefaultTextStyle(
        textAlign: TextAlign.center,
        style: const TextStyle(color: Colors.white, height: 1.5, fontSize: 14),
        child: Column(mainAxisSize:MainAxisSize.min, children: [
          Text(title ?? (ar ? 'عرض خاص' : 'Special offer'),
            style: const TextStyle(color:Color(0xffffd48a), fontWeight:FontWeight.bold)),
          Wrap(alignment:WrapAlignment.center, spacing:10, children: [
            Text(formatNumber(price + saved),style:const TextStyle(decoration:TextDecoration.lineThrough,decorationColor:Colors.white70,color:Colors.white70)),
            Text('🪙 ${formatNumber(price)}',style:const TextStyle(fontWeight:FontWeight.bold)),
            Text('−${controller.storeDiscountR36(product.id)}%'),
          ]),
          Text(ar ? 'توفّر ${formatNumber(saved)} توكن' : 'Save ${formatNumber(saved)} tokens',
            style:const TextStyle(color:Color(0xff7cead1),fontWeight:FontWeight.bold)),
          if (end != null) Text("${ar ? 'ينتهي بالتوقيت المحلي' : 'Ends in local time'} · \u2066${end.toString().substring(0,16)}\u2069",
            style:const TextStyle(fontSize:12)),
        ]),
      ),
    );
  }
}

class BlueDealSpotlight extends StatelessWidget {
  final AppController controller;
  final List<StoreProduct> products;
  const BlueDealSpotlight({super.key,required this.controller,required this.products});

  @override
  Widget build(BuildContext context) {
    final ar = controller.localeCode == 'ar';
    StoreProduct? best;
    var amount = 0;
    for (final item in products) {
      final value = blueSavings(controller, item);
      if (value > amount && (item.reusable || !controller.isOwnedActiveV176(item.id))) {
        best = item;
        amount = value;
      }
    }
    final deal = best;
    if (deal == null) return const SizedBox.shrink();
    return Column(children:[
      Text(ar ? 'أعلى توفير ضمن النتائج' : 'Biggest savings in these results',
        style: const TextStyle(fontWeight:FontWeight.bold)),
      BlueOfferReceipt(controller:controller,product:deal),
      TextButton.icon(onPressed:()=>showProductPreview(context,controller,deal),
        icon:const Icon(Icons.local_offer_outlined),
        label:Text(controller.nameFor(deal),textAlign:TextAlign.center)),
      const SizedBox(height:8),
    ]);
  }
}
