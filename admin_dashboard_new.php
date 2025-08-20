</div>

<!-- New Charts Section from Image -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Students by Grade Level Chart -->
    <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold text-gray-800">
                <i class="fas fa-chart-bar mr-2 text-blue-600"></i>Students by Grade Level
            </h3>
            <div class="bg-blue-100 p-2 rounded-lg">
                <i class="fas fa-info-circle text-blue-600"></i>
            </div>
        </div>
        <div style="height: 250px;">
            <canvas id="gradeLevelChart"></canvas>
        </div>
    </div>

    <!-- Students by Strand Chart -->
    <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold text-gray-800">
                <i class="fas fa-chart-pie mr-2 text-purple-600"></i>Students by Strand
            </h3>
            <div class="bg-purple-100 p-2 rounded-lg">
                <i class="fas fa-info-circle text-purple-600"></i>
            </div>
        </div>
        <div style="height: 250px;">
            <canvas id="studentsByStrandChart"></canvas>
        </div>
    </div>

    <!-- Research Status Chart -->
    <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold text-gray-800">
                <i class="fas fa-chart-bar mr-2 text-green-600"></i>Research Status
            </h3>
            <div class="bg-green-100 p-2 rounded-lg">
                <i class="fas fa-info-circle text-green-600"></i>
            </div>
        </div>
        <div style="height: 250px;">
            <canvas id="researchStatusSimpleChart"></canvas>
        </div>
    </div>
</div>

<!-- Student Registration Analytics -->