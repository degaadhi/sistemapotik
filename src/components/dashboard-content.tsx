'use client'

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Pill, Package, ShoppingCart, Users, TrendingUp, AlertCircle } from 'lucide-react'

interface StatCardProps {
  title: string
  value: string | number
  change?: string
  icon: React.ReactNode
  description: string
  trend?: 'up' | 'down' | 'neutral'
}

function StatCard({ title, value, change, icon, description, trend = 'neutral' }: StatCardProps) {
  const trendColors = {
    up: 'text-green-600 bg-green-50',
    down: 'text-red-600 bg-red-50',
    neutral: 'text-gray-600 bg-gray-50'
  }

  return (
    <Card className="bg-white border-blue-100 hover:shadow-lg transition-shadow">
      <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle className="text-sm font-medium text-gray-700">{title}</CardTitle>
        <div className="h-9 w-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shadow-md">
          {icon}
        </div>
      </CardHeader>
      <CardContent>
        <div className="text-2xl font-bold text-gray-800 mb-1">{value}</div>
        <div className="flex items-center gap-2">
          <p className="text-xs text-gray-600">{description}</p>
          {change && (
            <Badge className={trendColors[trend]}>
              {trend === 'up' && <TrendingUp className="w-3 h-3 mr-1" />}
              {change}
            </Badge>
          )}
        </div>
      </CardContent>
    </Card>
  )
}

export default function DashboardContent() {
  const stats = [
    {
      title: 'Total Produk',
      value: '1,234',
      change: '+12.5%',
      description: 'obat tersedia',
      icon: <Pill className="h-5 w-5 text-white" />,
      trend: 'up' as const
    },
    {
      title: 'Stok Rendah',
      value: '23',
      change: '-5',
      description: 'perlu restock',
      icon: <AlertCircle className="h-5 w-5 text-white" />,
      trend: 'down' as const
    },
    {
      title: 'Penjualan Hari Ini',
      value: 'Rp 5.2M',
      change: '+8.2%',
      description: 'transaksi berhasil',
      icon: <ShoppingCart className="h-5 w-5 text-white" />,
      trend: 'up' as const
    },
    {
      title: 'Pelanggan Aktif',
      value: '456',
      change: '+3.1%',
      description: 'bulan ini',
      icon: <Users className="h-5 w-5 text-white" />,
      trend: 'up' as const
    }
  ]

  const recentActivities = [
    { id: 1, product: 'Paracetamol 500mg', action: 'Penjualan', quantity: '10 pcs', time: '10 menit yang lalu', status: 'success' },
    { id: 2, product: 'Amoxicillin 250mg', action: 'Restock', quantity: '50 pcs', time: '30 menit yang lalu', status: 'info' },
    { id: 3, product: 'Vitamin C', action: 'Penjualan', quantity: '5 pcs', time: '45 menit yang lalu', status: 'success' },
    { id: 4, product: 'Ibuprofen 400mg', action: 'Hampir Habis', quantity: '3 pcs', time: '1 jam yang lalu', status: 'warning' },
    { id: 5, product: 'Antasida', action: 'Penjualan', quantity: '8 pcs', time: '2 jam yang lalu', status: 'success' },
  ]

  const lowStockProducts = [
    { id: 1, name: 'Paracetamol 500mg', stock: 5, minStock: 10, unit: 'box' },
    { id: 2, name: 'Antasida', stock: 8, minStock: 15, unit: 'box' },
    { id: 3, name: 'Koyo Hangat', stock: 3, minStock: 20, unit: 'pcs' },
    { id: 4, name: 'Masker Medis', stock: 12, minStock: 50, unit: 'box' },
  ]

  return (
    <div className="space-y-6">
      {/* Stats Grid */}
      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        {stats.map((stat, index) => (
          <StatCard key={index} {...stat} />
        ))}
      </div>

      {/* Content Grid */}
      <div className="grid gap-6 lg:grid-cols-2">
        {/* Recent Activities */}
        <Card className="bg-white border-blue-100">
          <CardHeader>
            <CardTitle className="text-gray-800">Aktivitas Terbaru</CardTitle>
            <CardDescription>Transaksi dan perubahan terkini</CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-4 max-h-96 overflow-y-auto">
              {recentActivities.map((activity) => (
                <div
                  key={activity.id}
                  className="flex items-start gap-3 p-3 rounded-lg bg-gradient-to-r from-sky-50 to-blue-50 border border-blue-100"
                >
                  <div
                    className={`
                      mt-1 h-2 w-2 rounded-full
                      ${activity.status === 'success' ? 'bg-green-500' : activity.status === 'warning' ? 'bg-yellow-500' : 'bg-blue-500'}
                    `}
                  />
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-medium text-gray-800">{activity.product}</p>
                    <p className="text-xs text-gray-600">{activity.action} • {activity.quantity}</p>
                  </div>
                  <span className="text-xs text-gray-500 whitespace-nowrap">{activity.time}</span>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>

        {/* Low Stock Alert */}
        <Card className="bg-white border-blue-100">
          <CardHeader>
            <CardTitle className="text-gray-800 flex items-center gap-2">
              <AlertCircle className="w-5 h-5 text-orange-500" />
              Peringatan Stok Rendah
            </CardTitle>
            <CardDescription>Produk yang perlu segera di-restock</CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-3 max-h-96 overflow-y-auto">
              {lowStockProducts.map((product) => (
                <div
                  key={product.id}
                  className="flex items-center justify-between p-3 rounded-lg bg-gradient-to-r from-orange-50 to-yellow-50 border border-orange-100"
                >
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-medium text-gray-800">{product.name}</p>
                    <p className="text-xs text-gray-600">
                      Stok: {product.stock} {product.unit} (Min: {product.minStock} {product.unit})
                    </p>
                  </div>
                  <Badge className="bg-orange-100 text-orange-700 border-orange-200">
                    Urgent
                  </Badge>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Top Products */}
      <Card className="bg-white border-blue-100">
        <CardHeader>
          <CardTitle className="text-gray-800">Produk Terlaris</CardTitle>
          <CardDescription>Produk dengan penjualan tertinggi minggu ini</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-4">
            {[
              { name: 'Paracetamol 500mg', sold: 120, revenue: 'Rp 600K' },
              { name: 'Vitamin C', sold: 95, revenue: 'Rp 475K' },
              { name: 'Amoxicillin 250mg', sold: 80, revenue: 'Rp 400K' },
              { name: 'Ibuprofen 400mg', sold: 65, revenue: 'Rp 325K' },
              { name: 'Antasida', sold: 55, revenue: 'Rp 165K' },
            ].map((product, index) => (
              <div key={index} className="flex items-center justify-between p-4 rounded-lg bg-gradient-to-r from-sky-50 to-blue-50 border border-blue-100 hover:shadow-md transition-shadow">
                <div className="flex items-center gap-4">
                  <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white font-bold shadow-md">
                    {index + 1}
                  </div>
                  <div>
                    <p className="text-sm font-medium text-gray-800">{product.name}</p>
                    <p className="text-xs text-gray-600">{product.sold} terjual</p>
                  </div>
                </div>
                <div className="text-right">
                  <p className="text-sm font-semibold text-sky-600">{product.revenue}</p>
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
